<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassExerciseSubmission;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MyStudentController extends Controller
{
    private function myStudent(Request $request): ?Student
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }
        return $user->student ?? Student::where('user_id', $user->id)->first();
    }

    public function enrollments(Request $request)
    {
        $student = $this->myStudent($request);
        abort_unless($student, 403, 'No student linked.');

        $student->load([
            'enrollments.course',
            'enrollments.courseClass.attendances.attendanceExercises.exercise',
            'enrollments.trimesterGrades',
        ]);

        // effective exercise totals per attendance = course-inherited + attendance-specific (deduplicated)
        $courseExerciseCounts = [];
        $classIds = $student->enrollments->pluck('course_class_id')->filter()->unique()->values();
        if ($classIds->isNotEmpty()) {
            $classes = \App\Models\CourseClass::whereIn('id', $classIds)->pluck('course_id', 'id');
            $courseIds = $classes->values()->unique()->values();
            if ($courseIds->isNotEmpty()) {
                $courseExerciseCounts = \App\Models\CourseExercise::whereIn('course_id', $courseIds)
                    ->selectRaw('course_id, count(*) as total')
                    ->groupBy('course_id')
                    ->pluck('total', 'course_id');
            }
        }

        $effectiveTotals = [];
        $courseExMap = [];
        $courseIdList = isset($courseIds) ? $courseIds->values()->all() : [];
        if ($courseIdList) {
            $courseExMap = \App\Models\CourseExercise::whereIn('course_id', $courseIdList)
                ->get(['course_id', 'class_exercise_id'])
                ->groupBy('course_id')
                ->map(fn ($rows) => $rows->pluck('class_exercise_id')->all())
                ->all();
        }
        foreach ($student->enrollments as $enr) {
            $courseId = $enr->courseClass?->course_id ?? $enr->course_id;
            $courseTotal = (int) ($courseExerciseCounts[$courseId] ?? 0);
            foreach ($enr->courseClass?->attendances ?? [] as $att) {
                $attIds = collect($att->attendanceExercises ?? [])->pluck('class_exercise_id')->all();
                // count attendance links whose exercise is not already in course set
                $courseExIds = $courseId ? ($courseExMap[$courseId] ?? []) : [];
                $extra = collect($attIds)->reject(fn ($id) => in_array($id, $courseExIds, true))->count();
                $effectiveTotals[$att->id] = $courseTotal + $extra;
            }
        }

        // Global completion: an exercise finished in ANY session/course counts
        // as finished in every attendance whose set contains it, so a student
        // joining a future course with the same exercise sees it completed.
        $finishedExerciseIds = ClassExerciseSubmission::where('student_id', $student->id)
            ->whereIn('status', ['submitted', 'graded'])
            ->distinct()
            ->pluck('class_exercise_id')->all();
        $finishedSet = array_flip($finishedExerciseIds);

        $byAttendance = [];
        foreach ($student->enrollments as $enr) {
            $courseId = $enr->courseClass?->course_id ?? $enr->course_id;
            $courseExIds = $courseId ? ($courseExMap[$courseId] ?? []) : [];
            foreach ($enr->courseClass?->attendances ?? [] as $att) {
                $attIds = collect($att->attendanceExercises ?? [])->pluck('class_exercise_id')->all();
                $effective = array_unique(array_merge($courseExIds, $attIds));
                $done = 0;
                foreach ($effective as $exId) {
                    if (isset($finishedSet[$exId])) {
                        $done++;
                    }
                }
                // attendance rows keyed by id; keep the max if the same attendance
                // were ever visited twice (defensive, enrollments are unique per class).
                $byAttendance[$att->id] = max($byAttendance[$att->id] ?? 0, $done);
            }
        }

        return response()->json([
            'student' => $student,
            'finished_by_attendance' => $byAttendance,
            'effective_total_by_attendance' => $effectiveTotals,
        ], Response::HTTP_OK);
    }

    public function grades(Request $request)
    {
        $student = $this->myStudent($request);
        abort_unless($student, 403, 'No student linked.');

        $subs = ClassExerciseSubmission::with(['exercise', 'attendance.courseClass.course'])
            ->where('student_id', $student->id)
            ->orderByDesc('updated_at')
            ->paginate(30);

        $avg = ClassExerciseSubmission::where('student_id', $student->id)
            ->whereNotNull('score')
            ->avg('score');

        return response()->json([
            'average_score' => $avg ? round((float) $avg, 2) : null,
            'submissions' => $subs,
        ], Response::HTTP_OK);
    }

    /**
     * Student-facing exercise detail: global completion status for this
     * student plus every enrolled course that contains the exercise
     * (with track/position and a session to continue in).
     */
    public function exerciseShow(Request $request, \App\Models\ClassExercise $exercise)
    {
        $student = $this->myStudent($request);
        abort_unless($student, 403, 'No student linked.');

        $exercise->load('options');

        // latest finished submission anywhere (global completion)
        $completion = ClassExerciseSubmission::with('attendance.courseClass.course')
            ->where('student_id', $student->id)
            ->where('class_exercise_id', $exercise->id)
            ->whereIn('status', [
                ClassExerciseSubmission::STATUS_SUBMITTED,
                ClassExerciseSubmission::STATUS_GRADED,
            ])
            ->orderByDesc('updated_at')
            ->first();

        // enrolled courses containing this exercise
        $enrollments = \App\Models\CourseEnrollment::with(['course', 'courseClass.attendances'])
            ->where('student_id', $student->id)
            ->get();

        $myCourses = [];
        foreach ($enrollments as $enr) {
            $courseId = $enr->courseClass?->course_id ?? $enr->course_id;
            if (! $courseId) {
                continue;
            }
            $link = \App\Models\CourseExercise::where('course_id', $courseId)
                ->where('class_exercise_id', $exercise->id)
                ->first();
            if (! $link) {
                continue;
            }
            $firstAttendance = $enr->courseClass?->attendances?->sortBy('id')->first();
            $myCourses[] = [
                'course_id' => $courseId,
                'course_title' => $enr->course?->title ?? $enr->courseClass?->course?->title,
                'track' => $link->track,
                'position' => $link->position,
                'course_class_id' => $enr->course_class_id,
                'course_class_name' => $enr->courseClass?->name,
                'attendance_id' => $firstAttendance?->id,
            ];
        }

        abort_unless($completion || $myCourses, 403, 'Exercise not available for this student.');

        return response()->json([
            'exercise' => $exercise,
            'completed' => (bool) $completion,
            'completion' => $completion,
            'my_courses' => $myCourses,
        ], Response::HTTP_OK);
    }
}
