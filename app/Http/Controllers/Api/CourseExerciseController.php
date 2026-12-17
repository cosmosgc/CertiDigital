<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassExercise;
use App\Models\Course;
use App\Models\CourseExercise;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CourseExerciseController extends Controller
{
    public function index(Course $course)
    {
        return response()->json(
            $course->courseExercises()->with('exercise.options')->get(),
            Response::HTTP_OK
        );
    }

    public function store(Request $request, Course $course)
    {
        $data = $request->validate([
            'class_exercise_id' => 'required|exists:class_exercises,id',
            'position' => 'nullable|integer|min:0',
            'track' => 'nullable|string|max:50',
        ]);

        $exists = CourseExercise::where('course_id', $course->id)
            ->where('class_exercise_id', $data['class_exercise_id'])
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Exercise already attached to this course.'], 422);
        }

        $track = mb_strtolower(trim($data['track'] ?? 'geral')) ?: 'geral';
        $position = $data['position']
            ?? CourseExercise::where('course_id', $course->id)->where('track', $track)->max('position') + 1;

        $link = CourseExercise::create([
            'course_id' => $course->id,
            'class_exercise_id' => $data['class_exercise_id'],
            'track' => $track,
            'position' => $position ?? 0,
        ]);

        return response()->json($link->load('exercise.options'), Response::HTTP_CREATED);
    }

    public function update(Request $request, Course $course, CourseExercise $courseExercise)
    {
        abort_unless($courseExercise->course_id === $course->id, 404);
        $data = $request->validate([
            'track' => 'sometimes|string|max:50',
            'position' => 'sometimes|integer|min:0',
        ]);
        if (array_key_exists('track', $data)) {
            $data['track'] = mb_strtolower(trim($data['track'])) ?: 'geral';
        }
        $courseExercise->update($data);

        return response()->json($courseExercise->load('exercise.options'), Response::HTTP_OK);
    }

    public function reorder(Request $request, Course $course)
    {
        $data = $request->validate([
            'ordered_ids' => 'required|array|min:1',
            'ordered_ids.*' => 'integer|exists:course_exercises,id',
        ]);

        foreach (array_values($data['ordered_ids']) as $pos => $id) {
            CourseExercise::where('id', $id)
                ->where('course_id', $course->id)
                ->update(['position' => $pos]);
        }

        return response()->json(
            $course->courseExercises()->with('exercise.options')->get(),
            Response::HTTP_OK
        );
    }

    public function destroy(Course $course, CourseExercise $courseExercise)
    {
        abort_unless($courseExercise->course_id === $course->id, 404);
        $courseExercise->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    /** List all bank exercises with "attached" flag for the attach picker. */
    public function bank(Course $course, Request $request)
    {
        $attachedIds = $course->courseExercises()->pluck('class_exercise_id')->all();
        $query = ClassExercise::with('options')->orderByDesc('id');

        if ($search = $request->query('search')) {
            $query->where('title', 'like', "%{$search}%");
        }

        $exercises = $query->paginate(20);
        $exercises->getCollection()->transform(function (ClassExercise $ex) use ($attachedIds) {
            $ex->setAttribute('attached', in_array($ex->id, $attachedIds, true));
            return $ex;
        });

        return response()->json($exercises, Response::HTTP_OK);
    }
}
