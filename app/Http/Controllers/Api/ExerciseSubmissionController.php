<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassExerciseSubmission;
use App\Models\CourseClassAttendance;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ExerciseSubmissionController extends Controller
{
    private function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();

        if ($user?->student) {
            return $user->student;
        }

        if ($user) {
            $student = Student::where('user_id', $user->id)->first();
            if ($student) {
                return $student;
            }
        }

        // admin previewing / grading on behalf of a student
        if ($request->filled('student_id')) {
            return Student::find($request->input('student_id'));
        }

        return null;
    }

    /** Admin: list submissions for an attendance (filter by student / exercise / status). */
    public function index(Request $request, CourseClassAttendance $attendance)
    {
        $query = ClassExerciseSubmission::with(['exercise', 'student', 'selectedOption'])
            ->where('course_class_attendance_id', $attendance->id);

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }
        if ($request->filled('class_exercise_id')) {
            $query->where('class_exercise_id', $request->integer('class_exercise_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return response()->json($query->orderByDesc('updated_at')->paginate(30), Response::HTTP_OK);
    }

    /** Student (or admin): get progress state for one attendance+student. */
    public function progress(Request $request, CourseClassAttendance $attendance)
    {
        $student = $this->resolveStudent($request);
        abort_unless($student, 404, 'Student not found for current user.');

        $attendance->loadMissing('courseClass');
        $courseId = $attendance->courseClass?->course_id;

        // Course-level exercises (inherited by every attendance of the course)
        // Ordered by track then position so each branch (word/excel/...) is sequential.
        $courseLinks = $courseId
            ? \App\Models\CourseExercise::with('exercise.options')
                ->where('course_id', $courseId)
                ->orderBy('track')->orderBy('position')->orderBy('id')->get()
            : collect();

        $links = $attendance->attendanceExercises()->with('exercise.options')->get();

        $submissions = ClassExerciseSubmission::where('course_class_attendance_id', $attendance->id)
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('class_exercise_id');

        // Global completion: finishing an exercise anywhere counts everywhere.
        // A step is finished if done in this session OR in any other session/course.
        $globalSubmissions = ClassExerciseSubmission::with('attendance.courseClass.course')
            ->where('student_id', $student->id)
            ->whereIn('status', [ClassExerciseSubmission::STATUS_SUBMITTED, ClassExerciseSubmission::STATUS_GRADED])
            ->orderByDesc('updated_at')
            ->get()
            ->keyBy('class_exercise_id');

        $steps = collect();
        $seenExerciseIds = [];

        foreach ($courseLinks as $link) {
            if (isset($seenExerciseIds[$link->class_exercise_id])) {
                continue;
            }
            $seenExerciseIds[$link->class_exercise_id] = true;
            $submission = $submissions->get($link->class_exercise_id);
            $completedElsewhere = (! $submission?->isFinished()) && $globalSubmissions->has($link->class_exercise_id);
            $effective = $submission ?? $globalSubmissions->get($link->class_exercise_id);
            $steps->push([
                'link_id' => 'course-' . $link->id,
                'position' => $steps->count(),
                'source' => 'course',
                'course_exercise_id' => $link->id,
                'track' => $link->track ?: 'geral',
                'exercise' => $link->exercise,
                'submission' => $submission,
                'effective_submission' => $effective,
                'completed_elsewhere' => $completedElsewhere,
                'finished' => (bool) $effective?->isFinished(),
                'locked' => false, // resolved below per-track
            ]);
        }

        foreach ($links as $link) {
            if (isset($seenExerciseIds[$link->class_exercise_id])) {
                continue;
            }
            $seenExerciseIds[$link->class_exercise_id] = true;
            $submission = $submissions->get($link->class_exercise_id);
            $completedElsewhere = (! $submission?->isFinished()) && $globalSubmissions->has($link->class_exercise_id);
            $effective = $submission ?? $globalSubmissions->get($link->class_exercise_id);
            $steps->push([
                'link_id' => 'attendance-' . $link->id,
                'position' => $steps->count(),
                'source' => 'attendance',
                'attendance_exercise_id' => $link->id,
                'track' => 'sessao',
                'exercise' => $link->exercise,
                'submission' => $submission,
                'effective_submission' => $effective,
                'completed_elsewhere' => $completedElsewhere,
                'finished' => (bool) $effective?->isFinished(),
                'locked' => false,
            ]);
        }

        // Sequential unlocking per course track: step N locked until step N-1 finished.
        $stepsByTrack = $steps->where('source', 'course')->groupBy('track');
        $lockedByLink = [];
        foreach ($stepsByTrack as $trackSteps) {
            $ordered = $trackSteps->sortBy(fn ($s) => $s['position'])->values();
            $prevFinished = true;
            foreach ($ordered as $s) {
                $lockedByLink[$s['link_id']] = ! $prevFinished && ! $s['finished'];
                $prevFinished = $prevFinished && $s['finished'];
                // once a step is unfinished, everything after it locks
                if (! $s['finished']) {
                    $prevFinished = false;
                }
            }
        }
        $steps = $steps->map(fn ($s) => array_merge($s, ['locked' => $lockedByLink[$s['link_id']] ?? false]))->values();

        // Per-track summary for branch tabs (word / excel / powerpoint / kids / geral / sessao...)
        $tracks = $steps->groupBy('track')->map(function ($group, $track) {
            $total = $group->count();
            $finished = $group->where('finished', true)->count();
            $firstOpen = $group->firstWhere('locked', false) ?? $group->first();
            return [
                'track' => $track,
                'label' => ucfirst($track),
                'total' => $total,
                'finished' => $finished,
                'percent' => $total ? (int) round($finished / $total * 100) : 0,
                'first_open_position' => $firstOpen['position'] ?? 0,
            ];
        })->values();

        $finished = $steps->where('finished', true)->count();

        return response()->json([
            'student_id' => $student->id,
            'total' => $steps->count(),
            'finished' => $finished,
            'percent' => $steps->count() ? (int) round($finished / $steps->count() * 100) : 0,
            'course_exercise_count' => $courseLinks->count(),
            'attendance_exercise_count' => $links->count(),
            'tracks' => $tracks,
            'steps' => $steps,
        ], Response::HTTP_OK);
    }

    /**
     * Student submits an answer. Handles all 4 types:
     * - multiple_choice: selected_option_id (auto-graded)
     * - open_text: open_answer (status=submitted, needs review)
     * - file_upload: file (status=submitted, needs review)
     * - custom_html: result_payload (+ optional score 0..points via JS trigger)
     */
    public function submit(Request $request, CourseClassAttendance $attendance)
    {
        $data = $request->validate([
            'class_exercise_id' => 'required|exists:class_exercises,id',
            'selected_option_id' => 'nullable|exists:class_exercise_options,id',
            'open_answer' => 'nullable|string|max:20000',
            'result_payload' => 'nullable|array',
            'result_score' => 'nullable|numeric|min:0',
            'files' => 'nullable|array|max:20',
            'files.*' => 'file|max:51200',
        ]);

        $student = $this->resolveStudent($request);
        abort_unless($student, 403, 'No student linked to this user.');

        $exercise = $attendance->exercises()->where('class_exercises.id', $data['class_exercise_id'])->first();
        if (! $exercise) {
            // fall back to course-inherited exercises
            $attendance->loadMissing('courseClass');
            $courseId = $attendance->courseClass?->course_id;
            $exercise = $courseId
                ? \App\Models\ClassExercise::where('class_exercises.id', $data['class_exercise_id'])
                    ->whereExists(function ($q) use ($courseId, $data) {
                        $q->selectRaw('1')->from('course_exercises')
                            ->whereColumn('course_exercises.class_exercise_id', 'class_exercises.id')
                            ->where('course_exercises.course_id', $courseId);
                    })->first()
                : null;
        }
        abort_unless($exercise, 404, 'Exercise is not attached to this attendance.');

        // enrollment check: student must belong to the class (admins bypass)
        $user = $request->user();
        $isAdmin = $user?->hasRole('admin');

        // Sequential track lock: a course exercise can only be submitted after
        // all previous exercises of the same track are finished (admins bypass).
        if (! $isAdmin) {
            $attendance->loadMissing('courseClass');
            $courseIdForLock = $attendance->courseClass?->course_id;
            if ($courseIdForLock) {
                $ownLink = \App\Models\CourseExercise::where('course_id', $courseIdForLock)
                    ->where('class_exercise_id', $exercise->id)
                    ->first();
                if ($ownLink) {
                    $siblings = \App\Models\CourseExercise::where('course_id', $courseIdForLock)
                        ->where('track', $ownLink->track)
                        ->orderBy('position')->orderBy('id')->get();
                    // Global completion: a previous track step finished in ANY session/course unlocks.
                    $finishedIds = ClassExerciseSubmission::where('student_id', $student->id)
                        ->whereIn('status', [ClassExerciseSubmission::STATUS_SUBMITTED, ClassExerciseSubmission::STATUS_GRADED])
                        ->distinct()
                        ->pluck('class_exercise_id')->all();
                    foreach ($siblings as $sib) {
                        if ($sib->class_exercise_id === $exercise->id) {
                            break;
                        }
                        if (! in_array($sib->class_exercise_id, $finishedIds, true)) {
                            return response()->json(['message' => 'Conclua a aula anterior da trilha (' . $ownLink->track . ') para desbloquear esta.'], 423);
                        }
                    }
                }
            }
        }
        if (! $isAdmin) {
            $enrolled = $attendance->courseClass->enrollments()->where('student_id', $student->id)->exists();
            abort_unless($enrolled, 403, 'Student is not enrolled in this class.');
        }

        $submission = ClassExerciseSubmission::firstOrNew([
            'class_exercise_id' => $exercise->id,
            'course_class_attendance_id' => $attendance->id,
            'student_id' => $student->id,
        ]);

        // Multiple uploads accumulate: each new file is appended to `files`
        // (per-exercise min/max rules are enforced below).
        $uploadedNow = [];
        if ($request->hasFile('file')) {
            $request->validate(['file' => 'file|max:51200']);
            $uploadedNow[] = $request->file('file');
        }
        if ($request->hasFile('files')) {
            foreach ((array) $request->file('files') as $f) {
                if ($f && $f->isValid()) {
                    $uploadedNow[] = $f;
                }
            }
        }
        if ($uploadedNow) {
            $list = $submission->fileList();
            foreach ($uploadedNow as $f) {
                $path = $f->store('exercises/submissions', 'public');
                $list[] = ['path' => $path, 'name' => $f->getClientOriginalName(), 'size' => $f->getSize()];
            }
            if ($exercise->max_files !== null && count($list) > (int) $exercise->max_files) {
                foreach (array_slice($list, count($list) - count($uploadedNow)) as $rollback) {
                    Storage::disk('public')->delete($rollback['path']);
                }
                return response()->json([
                    'message' => "Este exercício aceita no máximo {$exercise->max_files} arquivo(s). Você já enviou " . count($submission->fileList()) . ".",
                ], 422);
            }
            $submission->files = $list;
            $last = end($list);
            $submission->file_path = $last['path'];
            $submission->file_name = $last['name'];
        }

        switch ($exercise->type) {
            case 'multiple_choice':
                abort_unless(! empty($data['selected_option_id']), 422, 'Choose an option.');
                $option = $exercise->options()->where('id', $data['selected_option_id'])->first();
                abort_unless($option, 422, 'Invalid option for this exercise.');
                $submission->selected_option_id = $option->id;
                $submission->status = ClassExerciseSubmission::STATUS_GRADED;
                $submission->score = $option->is_correct ? $exercise->points : 0;
                $submission->submitted_at = now();
                $submission->graded_at = now();
                break;

            case 'open_text':
                abort_unless(filled($data['open_answer'] ?? null), 422, 'Answer text is required.');
                $submission->open_answer = $data['open_answer'];
                $submission->status = ClassExerciseSubmission::STATUS_SUBMITTED;
                $submission->submitted_at = now();
                break;

            case 'file_upload':
                $totalFiles = count($submission->fileList());
                $minFiles = max(1, (int) ($exercise->min_files ?? 1));
                abort_unless($totalFiles > 0, 422, 'File is required.');
                $submission->open_answer = $data['open_answer'] ?? $submission->open_answer;
                $submission->submitted_at = now();
                if ($totalFiles < $minFiles) {
                    // partial upload: keep the files as progress, but the
                    // exercise only counts as finished once the minimum is met
                    $missing = $minFiles - $totalFiles;
                    $submission->status = ClassExerciseSubmission::STATUS_STARTED;
                    $submission->save();

                    return response()->json(array_merge(
                        $submission->load(['exercise', 'selectedOption'])->toArray(),
                        ['message' => "Arquivo(s) guardado(s) ({$totalFiles}/{$minFiles}). Envie mais {$missing} para concluir."]
                    ), 422);
                }
                $submission->status = ClassExerciseSubmission::STATUS_SUBMITTED;
                break;

            case 'custom_html':
                // JS trigger: POST { result_payload, result_score? }
                if (isset($data['result_payload'])) {
                    $submission->result_payload = $data['result_payload'];
                }
                $score = $data['result_score'] ?? null;
                if ($score !== null) {
                    $submission->score = min(max((float) $score, 0), (float) $exercise->points);
                    $submission->status = ClassExerciseSubmission::STATUS_GRADED;
                    $submission->graded_at = now();
                } else {
                    $submission->status = ClassExerciseSubmission::STATUS_SUBMITTED;
                }
                $submission->submitted_at = now();
                break;
        }

        $submission->save();

        return response()->json($submission->load(['exercise', 'selectedOption']), Response::HTTP_OK);
    }

    /** Admin/instructor: grade a submission manually. */
    public function grade(Request $request, ClassExerciseSubmission $submission)
    {
        $data = $request->validate([
            'score' => 'nullable|numeric|min:0',
            'feedback' => 'nullable|string|max:5000',
            'status' => 'nullable|in:submitted,graded',
        ]);

        $submission->score = $data['score'] ?? $submission->score;
        $submission->feedback = $data['feedback'] ?? $submission->feedback;
        $submission->status = $data['status'] ?? ClassExerciseSubmission::STATUS_GRADED;
        $submission->graded_at = now();
        $submission->graded_by = $request->user()?->id;
        $submission->save();

        return response()->json($submission->load(['exercise', 'student', 'selectedOption']), Response::HTTP_OK);
    }

    /**
     * Instructor/admin: modify a student's progress directly.
     * - cleared: mark the exercise finished (creates the row if needed,
     *   graded with full points unless a score is given).
     * - reopened: reset to unfinished (keeps uploaded files/answers).
     */
    public function override(Request $request, CourseClassAttendance $attendance)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'class_exercise_id' => 'required|exists:class_exercises,id',
            'action' => 'required|in:cleared,reopened',
            'score' => 'nullable|numeric|min:0',
            'feedback' => 'nullable|string|max:5000',
        ]);

        $student = \App\Models\Student::findOrFail($data['student_id']);
        abort_unless(
            $attendance->courseClass->enrollments()->where('student_id', $student->id)->exists(),
            403, 'Student is not enrolled in this class.'
        );

        $exercise = $attendance->exercises()->where('class_exercises.id', $data['class_exercise_id'])->first();
        if (! $exercise) {
            $attendance->loadMissing('courseClass');
            $courseId = $attendance->courseClass?->course_id;
            $exercise = $courseId
                ? \App\Models\ClassExercise::where('class_exercises.id', $data['class_exercise_id'])
                    ->whereExists(function ($q) use ($courseId) {
                        $q->selectRaw('1')->from('course_exercises')
                            ->whereColumn('course_exercises.class_exercise_id', 'class_exercises.id')
                            ->where('course_exercises.course_id', $courseId);
                    })->first()
                : null;
        }
        abort_unless($exercise, 404, 'Exercise is not attached to this session.');

        $adminId = $request->user()?->id
            ?? $request->input('user_id')
            ?? $request->header('X-User-Id');

        if ($data['action'] === 'cleared') {
            $submission = ClassExerciseSubmission::firstOrNew([
                'class_exercise_id' => $exercise->id,
                'course_class_attendance_id' => $attendance->id,
                'student_id' => $student->id,
            ]);
            $submission->status = ClassExerciseSubmission::STATUS_GRADED;
            $submission->score = $data['score'] ?? $exercise->points;
            $submission->feedback = $data['feedback']
                ?? $submission->feedback
                ?? 'Marcado como concluído pelo instrutor.';
            $submission->submitted_at = $submission->submitted_at ?? now();
            $submission->graded_at = now();
            $submission->graded_by = $adminId;
            $submission->save();
        } else {
            $submission = ClassExerciseSubmission::where([
                'class_exercise_id' => $exercise->id,
                'course_class_attendance_id' => $attendance->id,
                'student_id' => $student->id,
            ])->first();
            abort_unless($submission, 404, 'No progress to reopen for this student.');
            $submission->status = ClassExerciseSubmission::STATUS_STARTED;
            $submission->score = null;
            $submission->submitted_at = null;
            $submission->graded_at = null;
            $submission->graded_by = $adminId;
            $submission->save();
        }

        return response()->json($submission->load(['exercise', 'student', 'selectedOption']), Response::HTTP_OK);
    }

    public function downloadPrompt(Request $request, CourseClassAttendance $attendance, int $exerciseId)
    {
        $exercise = $attendance->exercises()->where('class_exercises.id', $exerciseId)->first();
        if (! $exercise) {
            $attendance->loadMissing('courseClass');
            $courseId = $attendance->courseClass?->course_id;
            $exercise = $courseId
                ? \App\Models\ClassExercise::where('class_exercises.id', $exerciseId)
                    ->whereExists(function ($q) use ($courseId) {
                        $q->selectRaw('1')->from('course_exercises')
                            ->whereColumn('course_exercises.class_exercise_id', 'class_exercises.id')
                            ->where('course_exercises.course_id', $courseId);
                    })->first()
                : null;
        }
        abort_unless($exercise, 404);
        // ?file=N selects one of several support files; default = primary.
        if ($request->has('file')) {
            $list = $exercise->attachmentList();
            $picked = $list[$request->integer('file')] ?? null;
            abort_unless($picked, 404);
            return Storage::disk('public')->download($picked['path'], $picked['name'] ?? basename($picked['path']));
        }
        abort_unless($exercise->attachment_path, 404);
        return Storage::disk('public')->download($exercise->attachment_path, $exercise->attachment_name ?? basename($exercise->attachment_path));
    }

    public function downloadSubmission(Request $request, ClassExerciseSubmission $submission)
    {
        // ?file=N selects one of several uploaded files; default = latest.
        if ($request->has('file')) {
            $list = $submission->fileList();
            $picked = $list[$request->integer('file')] ?? null;
            abort_unless($picked, 404);
            return Storage::disk('public')->download($picked['path'], $picked['name'] ?? basename($picked['path']));
        }
        abort_unless($submission->file_path, 404);
        return Storage::disk('public')->download($submission->file_path, $submission->file_name ?? basename($submission->file_path));
    }
}
