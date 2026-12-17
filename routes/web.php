<?php

use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\PerformanceReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CertificateSettingController;
use App\Http\Controllers\ScheduleEventController;
use App\Models\CourseClass;
use App\Models\CourseClassAttendance;
use App\Models\CourseEnrollment;
use App\Models\Student;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('app');
})->name('home');

Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/dashboard/live-classes', [\App\Http\Controllers\DashboardController::class, 'liveClasses'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard.live-classes');

Route::get('/schedule-events', [ScheduleEventController::class, 'index'])->name('schedule-events.index');

Route::middleware('auth')->group(function () {
    // Student portal (any authenticated user; controller aborts if not linked, except claim page)
    Route::get('/my', [\App\Http\Controllers\MyPortalController::class, 'dashboard'])->name('my.dashboard');
    Route::get('/my/claim', [\App\Http\Controllers\MyPortalController::class, 'claim'])->name('my.claim');
    Route::get('/my/classes/request', [\App\Http\Controllers\MyPortalController::class, 'requestClasses'])->name('my.classes.request');
    Route::get('/my/classes/{courseClass}', [\App\Http\Controllers\MyPortalController::class, 'classShow'])->name('my.classes.show');
    Route::get('/my/exercises/{exercise}', [\App\Http\Controllers\MyPortalController::class, 'exerciseShow'])->name('my.exercises.show');
    Route::get('/my/exercises/{exercise}/roteiro', [\App\Http\Controllers\MyPortalController::class, 'exerciseRoteiro'])->name('my.exercises.roteiro');
    Route::get('/my/classes/{courseClass}/attendances/{attendance}/exercises', [\App\Http\Controllers\MyPortalController::class, 'attendanceExercises'])->name('my.attendances.exercises');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // pages that any authenticated user can view
    Route::view('/certificates/emit', 'certificates.emit')->middleware('role:admin|instructor')->name('certificates.emit');

    // administrative pages (only for users with the `admin` role)
    Route::middleware('role:admin')->group(function () {
        // AI chat with external LLM + MCP tools (admin only)
        Route::get('/ai/chat', [\App\Http\Controllers\AiChatController::class, 'index'])->name('ai.chat.index');
        Route::post('/ai/chat', [\App\Http\Controllers\AiChatController::class, 'chat'])->name('ai.chat');
        Route::get('/ai/tools', [\App\Http\Controllers\AiChatController::class, 'tools'])->name('ai.tools');
        Route::get('/schedule-events/manage', [ScheduleEventController::class, 'manage'])->name('schedule-events.manage');
        Route::view('/students', 'students.index')->name('students.index');
        Route::view('/exercises', 'exercises.index')->name('exercises.index');
        Route::get('/exercises/{classExercise}', function (App\Models\ClassExercise $classExercise) {
            return view('exercises.show', compact('classExercise'));
        })->name('exercises.show');
        Route::get('/exercises/{classExercise}/roteiro', function (App\Models\ClassExercise $classExercise) {
            return view('exercises.roteiro', [
                'exercise' => $classExercise,
                'backUrl' => route('exercises.show', $classExercise),
                'embed' => request()->boolean('embed'),
            ]);
        })->name('exercises.roteiro');
        Route::view('/student-links', 'admin.student-links')->name('admin.student-links.index');
        Route::view('/course-class-requests', 'admin.course-class-requests')->name('admin.course-class-requests.index');
        Route::get('/students/{student}', function (Student $student) {
            return view('students.show', compact('student'));
        })->name('students.show');
        Route::view('/instructors', 'instructors.index')->name('instructors.index');
        Route::view('/courses', 'courses.index')->name('courses.index');
        Route::get('/courses/{course}', function (App\Models\Course $course) {
            return view('courses.show', compact('course'));
        })->name('courses.show');
        Route::view('/course-classes', 'course-classes.index')->name('course-classes.index');
        Route::get('/course-classes/{courseClass}', function (CourseClass $courseClass) {
            return view('course-classes.show', compact('courseClass'));
        })->name('course-classes.show');
        Route::get('/course-classes/{courseClass}/manage', function (CourseClass $courseClass) {
            return view('course-classes.manage', compact('courseClass'));
        })->name('course-classes.manage');
        Route::get('/course-classes/{courseClass}/enrollments/{courseEnrollment}', function (CourseClass $courseClass, CourseEnrollment $courseEnrollment) {
            abort_unless($courseEnrollment->course_class_id === $courseClass->id, 404);

            return view('course-classes.enrollment', compact('courseClass', 'courseEnrollment'));
        })->name('course-class-enrollments.show');
        Route::get('/course-classes/{courseClass}/attendances/{courseClassAttendance}', function (CourseClass $courseClass, CourseClassAttendance $courseClassAttendance) {
            abort_unless($courseClassAttendance->course_class_id === $courseClass->id, 404);

            return view('course-classes.attendance', compact('courseClass', 'courseClassAttendance'));
        })->name('course-class-attendances.show');
        Route::get('/course-classes/{courseClass}/attendance-report', function (CourseClass $courseClass) {
            return view('course-classes.attendance-report', compact('courseClass'));
        })->name('course-classes.attendance-report');
        Route::get('/course-classes/{courseClass}/performance-report', [PerformanceReportController::class, 'show'])->name('course-classes.performance-report');
        Route::get('/course-classes/{courseClass}/performance-report/export-xlsx', [\App\Http\Controllers\ExportPerformanceReportController::class, 'export'])->name('course-classes.performance-report.export-xlsx');
        Route::view('/certificates', 'certificates.index')->name('certificates.index');
        Route::get('/financial/reports', [FinancialReportController::class, 'index'])->name('financial.reports');
        Route::post('/financial/reports/instructors/{instructor}/contract', [FinancialReportController::class, 'saveInstructorContract'])
            ->name('financial.reports.instructor-contract.save');
        Route::post('/financial/reports/instructors/{instructor}/pay', [FinancialReportController::class, 'savePayment'])
            ->name('financial.reports.instructor-pay');

        // Certificate settings routes
        Route::get('/certificate-settings', [CertificateSettingController::class, 'edit'])->name('certificate-settings.edit');
        Route::put('/certificate-settings', [CertificateSettingController::class, 'update'])->name('certificate-settings.update');

        // admin user/role management + central panel
        Route::get('/admin', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])
            ->name('admin.dashboard');
        Route::get('/admin/users', [\App\Http\Controllers\Admin\UserController::class, 'index'])
            ->name('admin.users.index');
        Route::put('/admin/users/{user}/roles', [\App\Http\Controllers\Admin\UserController::class, 'syncRoles'])
            ->name('admin.users.sync-roles');
        Route::delete('/admin/users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'destroy'])
            ->name('admin.users.destroy');
        Route::post('/admin/roles', [\App\Http\Controllers\Admin\UserController::class, 'storeRole'])
            ->name('admin.roles.store');
    });
});
Route::get('/certificates/{certificate}/print', [\App\Http\Controllers\CertificatePrintController::class, 'show'])->name('certificates.print');


require __DIR__.'/auth.php';
