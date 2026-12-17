<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassExercise;
use App\Models\CourseClassAttendance;
use App\Models\CourseClassAttendanceExercise;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AttendanceExerciseController extends Controller
{
    public function index(CourseClassAttendance $attendance)
    {
        return response()->json(
            $attendance->attendanceExercises()->with('exercise.options')->get(),
            Response::HTTP_OK
        );
    }

    public function store(Request $request, CourseClassAttendance $attendance)
    {
        $data = $request->validate([
            'class_exercise_id' => 'required|exists:class_exercises,id',
            'position' => 'nullable|integer|min:0',
        ]);

        $exists = CourseClassAttendanceExercise::where('course_class_attendance_id', $attendance->id)
            ->where('class_exercise_id', $data['class_exercise_id'])
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Exercise already attached to this attendance.'], 422);
        }

        $position = $data['position'] ?? CourseClassAttendanceExercise::where('course_class_attendance_id', $attendance->id)->max('position') + 1;

        $link = CourseClassAttendanceExercise::create([
            'course_class_attendance_id' => $attendance->id,
            'class_exercise_id' => $data['class_exercise_id'],
            'position' => $position ?? 0,
        ]);

        return response()->json($link->load('exercise.options'), Response::HTTP_CREATED);
    }

    public function reorder(Request $request, CourseClassAttendance $attendance)
    {
        $data = $request->validate([
            'ordered_ids' => 'required|array|min:1',
            'ordered_ids.*' => 'integer|exists:attendance_exercises,id',
        ]);

        foreach (array_values($data['ordered_ids']) as $pos => $id) {
            CourseClassAttendanceExercise::where('id', $id)
                ->where('course_class_attendance_id', $attendance->id)
                ->update(['position' => $pos]);
        }

        return response()->json(
            $attendance->attendanceExercises()->with('exercise.options')->get(),
            Response::HTTP_OK
        );
    }

    public function destroy(CourseClassAttendance $attendance, CourseClassAttendanceExercise $attendanceExercise)
    {
        abort_unless($attendanceExercise->course_class_attendance_id === $attendance->id, 404);
        $attendanceExercise->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    /** List all bank exercises with "attached" flag for the attach picker. */
    public function bank(CourseClassAttendance $attendance, Request $request)
    {
        $attachedIds = $attendance->attendanceExercises()->pluck('class_exercise_id')->all();
        $attendance->loadMissing('courseClass');
        $courseId = $attendance->courseClass?->course_id;
        $inheritedIds = $courseId
            ? \App\Models\CourseExercise::where('course_id', $courseId)->pluck('class_exercise_id')->all()
            : [];
        $query = ClassExercise::with('options')->orderByDesc('id');

        if ($search = $request->query('search')) {
            $query->where('title', 'like', "%{$search}%");
        }

        $exercises = $query->paginate(20);
        $exercises->getCollection()->transform(function (ClassExercise $ex) use ($attachedIds, $inheritedIds) {
            $ex->setAttribute('attached', in_array($ex->id, $attachedIds, true));
            $ex->setAttribute('inherited', in_array($ex->id, $inheritedIds, true));
            return $ex;
        });

        return response()->json($exercises, Response::HTTP_OK);
    }
}
