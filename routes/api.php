<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\CourseClassController;
use App\Http\Controllers\Api\CourseClassAttendanceController;
use App\Http\Controllers\Api\CourseClassAttendanceRecordController;
use App\Http\Controllers\Api\PerformanceReportController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\InstructorController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\CourseEnrollmentController;
use App\Http\Controllers\Api\VerificationLogController;
use App\Http\Controllers\Api\ScheduleEventController;
use App\Http\Controllers\Api\StudentAnnotationController;

Route::name('api.')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    })->middleware('auth:sanctum');

    // Public read endpoints
    Route::apiResource('courses', CourseController::class)->only(['index', 'show']);
    Route::apiResource('course-classes', CourseClassController::class)->only(['index', 'show']);
    Route::apiResource('certificates', CertificateController::class)->only(['index', 'show']);
    Route::apiResource('students', StudentController::class)->only(['index', 'show']);
    Route::apiResource('instructors', InstructorController::class)->only(['index', 'show']);
    Route::apiResource('schedule-events', ScheduleEventController::class)->only(['index', 'show']);
    Route::get('certificates/code/{code}', [CertificateController::class, 'getByCode'])->name('certificates.code.show');
    Route::post('certificates/{code}/verify', [CertificateController::class, 'verify']);

    // Student self-service. NOTE: api routes are stateless by default, so we
    // add cookie encryption + session here; otherwise the web login session
    // is invisible and every call 401s. (No CSRF middleware: blades send
    // X-CSRF-TOKEN anyway, and embedded custom_html exercises POST raw JSON.)
    Route::middleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Session\Middleware\StartSession::class,
        'auth',
    ])->group(function () {
        Route::post('student-links/claim', [\App\Http\Controllers\Api\StudentLinkController::class, 'claim'])->name('student-links.claim');
        Route::get('student-links/my-status', [\App\Http\Controllers\Api\StudentLinkController::class, 'myStatus'])->name('student-links.my-status');
        // student self-service course-class enrollment requests
        Route::get('course-class-requests/available-classes', [\App\Http\Controllers\Api\CourseClassRequestController::class, 'available'])->name('course-class-requests.available');
        Route::get('course-class-requests/my-requests', [\App\Http\Controllers\Api\CourseClassRequestController::class, 'myRequests'])->name('course-class-requests.my');
        Route::post('course-class-requests', [\App\Http\Controllers\Api\CourseClassRequestController::class, 'store'])->name('course-class-requests.store');
        Route::delete('course-class-requests/{courseClassRequest}', [\App\Http\Controllers\Api\CourseClassRequestController::class, 'cancel'])->name('course-class-requests.cancel');
        Route::get('attendances/{attendance}/exercise-progress', [\App\Http\Controllers\Api\ExerciseSubmissionController::class, 'progress'])->name('attendances.exercise-progress');
        Route::post('attendances/{attendance}/exercise-submissions', [\App\Http\Controllers\Api\ExerciseSubmissionController::class, 'submit'])->name('attendances.exercise-submissions.submit');
        Route::get('attendances/{attendance}/exercises/{exerciseId}/download-prompt', [\App\Http\Controllers\Api\ExerciseSubmissionController::class, 'downloadPrompt'])->name('attendances.exercises.download-prompt');
        Route::get('exercise-submissions/{submission}/download', [\App\Http\Controllers\Api\ExerciseSubmissionController::class, 'downloadSubmission'])->name('exercise-submissions.download');
        // student portal data (enrollments, grades, history)
        Route::get('my/enrollments', [\App\Http\Controllers\Api\MyStudentController::class, 'enrollments'])->name('my.enrollments');
        Route::get('my/grades', [\App\Http\Controllers\Api\MyStudentController::class, 'grades'])->name('my.grades');
        Route::get('my/exercises/{exercise}', [\App\Http\Controllers\Api\MyStudentController::class, 'exerciseShow'])->name('my.exercises.show');
    });

    // Protected endpoints (require administrator privileges).
    // Previously we used the Spatie `role:admin` middleware along with
    // `auth:sanctum`. the custom `admin.only` middleware bundles both
    // checks (authentication + role) so you no longer need to include a
    // separate `auth:` guard.  switch to it below and remove the `role:`
    // entry if you prefer.
    //
    // Example with both guards:
    // Route::middleware(['auth:sanctum','role:admin'])->group(function () {
    //
    // Example using our new middleware:
    //
    // Like the student group above, the admin group must also start the web
    // session: otherwise `$request->user()` is always null on these stateless
    // api routes and every admin action (role sync, delete, manual linking)
    // would fail or fall back to the spoofable X-User-Id header.
    Route::middleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Session\Middleware\StartSession::class,
        'admin.only',
    ])->group(function () {
        // Admin user listing (search + pagination for the admin screens).
        Route::get('admin/users', [\App\Http\Controllers\Admin\UserController::class, 'list'])->name('admin.users');

        Route::apiResource('courses', CourseController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('course-classes', CourseClassController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('class-exercises', \App\Http\Controllers\Api\ClassExerciseController::class);
        Route::get('courses/{course}/bank', [\App\Http\Controllers\Api\CourseExerciseController::class, 'bank'])->name('courses.bank');
        Route::get('courses/{course}/exercises', [\App\Http\Controllers\Api\CourseExerciseController::class, 'index'])->name('courses.exercises.index');
        Route::post('courses/{course}/exercises', [\App\Http\Controllers\Api\CourseExerciseController::class, 'store'])->name('courses.exercises.store');
        Route::post('courses/{course}/exercises/reorder', [\App\Http\Controllers\Api\CourseExerciseController::class, 'reorder'])->name('courses.exercises.reorder');
        Route::patch('courses/{course}/exercises/{courseExercise}', [\App\Http\Controllers\Api\CourseExerciseController::class, 'update'])->name('courses.exercises.update');
        Route::delete('courses/{course}/exercises/{courseExercise}', [\App\Http\Controllers\Api\CourseExerciseController::class, 'destroy'])->name('courses.exercises.destroy');
        Route::get('course-class-attendances/{attendance}/bank', [\App\Http\Controllers\Api\AttendanceExerciseController::class, 'bank'])->name('attendances.bank');
        Route::get('course-class-attendances/{attendance}/exercises', [\App\Http\Controllers\Api\AttendanceExerciseController::class, 'index'])->name('attendances.exercises.index');
        Route::post('course-class-attendances/{attendance}/exercises', [\App\Http\Controllers\Api\AttendanceExerciseController::class, 'store'])->name('attendances.exercises.store');
        Route::post('course-class-attendances/{attendance}/exercises/reorder', [\App\Http\Controllers\Api\AttendanceExerciseController::class, 'reorder'])->name('attendances.exercises.reorder');
        Route::delete('course-class-attendances/{attendance}/exercises/{attendanceExercise}', [\App\Http\Controllers\Api\AttendanceExerciseController::class, 'destroy'])->name('attendances.exercises.destroy');
        Route::get('course-class-attendances/{attendance}/exercise-submissions', [\App\Http\Controllers\Api\ExerciseSubmissionController::class, 'index'])->name('attendances.exercise-submissions.index');
        Route::post('course-class-attendances/{attendance}/progress-override', [\App\Http\Controllers\Api\ExerciseSubmissionController::class, 'override'])->name('attendances.progress.override');
        Route::put('exercise-submissions/{submission}/grade', [\App\Http\Controllers\Api\ExerciseSubmissionController::class, 'grade'])->name('exercise-submissions.grade');
        Route::get('student-link-requests', [\App\Http\Controllers\Api\StudentLinkController::class, 'index'])->name('student-link-requests.index');
        Route::post('student-link-requests/{linkRequest}/review', [\App\Http\Controllers\Api\StudentLinkController::class, 'review'])->name('student-link-requests.review');
        Route::post('student-links/manual-link', [\App\Http\Controllers\Api\StudentLinkController::class, 'manualLink'])->name('student-links.manual-link');
        Route::delete('students/{student}/unlink-user', [\App\Http\Controllers\Api\StudentLinkController::class, 'unlink'])->name('students.unlink-user');
        // admin review of course-class enrollment requests
        Route::get('course-class-requests', [\App\Http\Controllers\Api\CourseClassRequestController::class, 'index'])->name('course-class-requests.index');
        Route::post('course-class-requests/{courseClassRequest}/review', [\App\Http\Controllers\Api\CourseClassRequestController::class, 'review'])->name('course-class-requests.review');
        Route::post('course-classes/{course_class}/attendances', [CourseClassAttendanceController::class, 'store'])->name('course-classes.attendances.store');
        Route::put('course-class-attendances/{course_class_attendance}', [CourseClassAttendanceController::class, 'update'])->name('course-class-attendances.update');
        Route::delete('course-class-attendances/{course_class_attendance}', [CourseClassAttendanceController::class, 'destroy'])->name('course-class-attendances.destroy');
        Route::post('course-class-attendances/{course_class_attendance}/records', [CourseClassAttendanceRecordController::class, 'store'])->name('course-class-attendances.records.store');
        Route::put('course-class-attendance-records/{course_class_attendance_record}', [CourseClassAttendanceRecordController::class, 'update'])->name('course-class-attendance-records.update');
        Route::delete('course-class-attendance-records/{course_class_attendance_record}', [CourseClassAttendanceRecordController::class, 'destroy'])->name('course-class-attendance-records.destroy');
        Route::apiResource('students', StudentController::class)->only(['store', 'update', 'destroy']);
        Route::get('admin/students/{student}', [StudentController::class, 'detail'])->name('admin.students.show');
        Route::apiResource('instructors', InstructorController::class)->only(['store', 'update', 'destroy']);
        Route::post('schedule-events/bulk-destroy', [ScheduleEventController::class, 'destroyMany'])->name('schedule-events.bulk-destroy');
        Route::post('course-class-attendances/bulk-destroy', [CourseClassAttendanceController::class, 'destroyMany'])->name('course-class-attendances.bulk-destroy');
        Route::apiResource('schedule-events', ScheduleEventController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('certificates', CertificateController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('course-enrollments', CourseEnrollmentController::class);
        Route::apiResource('student-annotations', StudentAnnotationController::class);
        Route::apiResource('verification-logs', VerificationLogController::class)->only(['index', 'store', 'show', 'destroy']);

        // admin user/role management endpoints
        Route::post('admin/users/{user}/toggle-admin', [\App\Http\Controllers\Admin\UserController::class, 'toggleAdmin'])->name('admin.users.toggle-admin');
        Route::put('admin/users/{user}/roles', [\App\Http\Controllers\Admin\UserController::class, 'syncRoles'])->name('admin.users.sync-roles');
        Route::delete('admin/users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'destroy'])->name('admin.users.destroy');
        Route::post('admin/roles', [\App\Http\Controllers\Admin\UserController::class, 'storeRole'])->name('admin.roles.store');
    });
        // performance report
    Route::get('course-classes/{course_class}/performance-report', [PerformanceReportController::class, 'show'])->name('course-classes.performance-report');


});
