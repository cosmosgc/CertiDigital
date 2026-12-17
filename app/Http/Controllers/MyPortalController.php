<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\CourseClassAttendance;
use App\Models\Student;
use Illuminate\Http\Request;

class MyPortalController extends Controller
{
    private function myStudent(Request $request): Student
    {
        $user = $request->user();
        $student = $user?->student ?? Student::where('user_id', $user?->id)->first();
        abort_unless($student, 403, 'No student record linked to this account.');

        return $student;
    }

    public function dashboard(Request $request)
    {
        return view('my.dashboard');
    }

    public function claim()
    {
        return view('my.claim');
    }

    /**
     * Student self-service page for requesting enrollment in a course class.
     * Available to any authenticated user (approval creates the student link).
     */
    public function requestClasses()
    {
        return view('my.request-classes');
    }

    public function classShow(Request $request, CourseClass $courseClass)
    {
        $student = $this->myStudent($request);
        abort_unless(
            $courseClass->enrollments()->where('student_id', $student->id)->exists(),
            403
        );

        return view('my.class-show', compact('courseClass'));
    }

    public function attendanceExercises(Request $request, CourseClass $courseClass, CourseClassAttendance $attendance)
    {
        abort_unless($attendance->course_class_id === $courseClass->id, 404);
        $student = $this->myStudent($request);
        abort_unless(
            $courseClass->enrollments()->where('student_id', $student->id)->exists(),
            403
        );

        return view('my.attendance-exercises', compact('courseClass', 'attendance'));
    }

    public function exerciseShow(Request $request, \App\Models\ClassExercise $exercise)
    {
        $student = $this->myStudent($request);

        $inMyCourse = \App\Models\CourseExercise::where('class_exercise_id', $exercise->id)
            ->whereIn('course_id', function ($q) use ($student) {
                $q->select('course_id')
                    ->from('course_enrollments')
                    ->where('student_id', $student->id);
            })->exists()
            || \App\Models\CourseExercise::where('class_exercise_id', $exercise->id)
                ->whereIn('course_id', function ($q) use ($student) {
                    $q->select('course_classes.course_id')
                        ->from('course_classes')
                        ->join('course_enrollments', 'course_enrollments.course_class_id', '=', 'course_classes.id')
                        ->where('course_enrollments.student_id', $student->id);
                })->exists();

        $hasSubmission = \App\Models\ClassExerciseSubmission::where('student_id', $student->id)
            ->where('class_exercise_id', $exercise->id)
            ->exists();

        abort_unless($inMyCourse || $hasSubmission, 403);

        return view('my.exercise-show', compact('exercise'));
    }

    public function exerciseRoteiro(Request $request, \App\Models\ClassExercise $exercise)
    {
        abort_unless($this->canViewExercise($request, $exercise), 403);

        return view('exercises.roteiro', [
            'exercise' => $exercise,
            'backUrl' => route('my.exercises.show', $exercise),
            'embed' => $request->boolean('embed'),
        ]);
    }

    private function canViewExercise(Request $request, \App\Models\ClassExercise $exercise): bool
    {
        $student = $this->myStudent($request);

        return \App\Models\CourseExercise::where('class_exercise_id', $exercise->id)
            ->whereIn('course_id', function ($q) use ($student) {
                $q->select('course_id')
                    ->from('course_enrollments')
                    ->where('student_id', $student->id);
            })->exists()
            || \App\Models\CourseExercise::where('class_exercise_id', $exercise->id)
                ->whereIn('course_id', function ($q) use ($student) {
                    $q->select('course_classes.course_id')
                        ->from('course_classes')
                        ->join('course_enrollments', 'course_enrollments.course_class_id', '=', 'course_classes.id')
                        ->where('course_enrollments.student_id', $student->id);
                })->exists()
            || \App\Models\ClassExerciseSubmission::where('student_id', $student->id)
                ->where('class_exercise_id', $exercise->id)
                ->exists();
    }
}
