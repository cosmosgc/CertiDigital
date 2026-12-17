<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassExercise;
use App\Models\ClassExerciseOption;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ClassExerciseController extends Controller
{
    public function index(Request $request)
    {
        $query = ClassExercise::with(['options', 'attendances'])->withCount(['submissions']);

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        return response()->json($query->orderByDesc('id')->paginate(15), Response::HTTP_OK);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'type' => 'required|in:multiple_choice,open_text,file_upload,custom_html',
            'instructions' => 'nullable|string',
            'custom_html' => 'nullable|string',
            'guide_text' => 'nullable|string',
            'min_files' => 'nullable|integer|min:0|max:100',
            'max_files' => 'nullable|integer|min:1|max:100',
            'points' => 'nullable|numeric|min:0',
            'options' => 'nullable|array|max:10',
            'options.*.option_text' => 'required_with:options|string',
            'options.*.is_correct' => 'nullable|boolean',
            'attachments' => 'nullable|array|max:20',
            'attachments.*' => 'file|max:51200',
        ]);

        if (($data['type'] ?? '') === 'custom_html' && blank($data['custom_html'] ?? null)) {
            return response()->json(['message' => 'custom_html is required for custom_html type.'], 422);
        }

        $exercise = ClassExercise::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'instructions' => $data['instructions'] ?? null,
            'custom_html' => $data['custom_html'] ?? null,
            'guide_text' => $data['guide_text'] ?? null,
            'min_files' => $data['min_files'] ?? 1,
            'max_files' => $data['max_files'] ?? null,
            'points' => $data['points'] ?? 10,
            'created_by' => $request->user()?->id,
        ]);

        if (! empty($data['options']) && $exercise->type === 'multiple_choice') {
            foreach (array_values($data['options']) as $i => $opt) {
                $exercise->options()->create([
                    'option_text' => $opt['option_text'],
                    'is_correct' => (bool) ($opt['is_correct'] ?? false),
                    'position' => $i,
                ]);
            }
        }

        if ($request->hasFile('attachment')) {
            $request->validate(['attachment' => 'file|max:20480']);
            $path = $request->file('attachment')->store('exercises/prompts', 'public');
            $exercise->update([
                'attachment_path' => $path,
                'attachment_name' => $request->file('attachment')->getClientOriginalName(),
            ]);
        }

        $this->appendAttachments($exercise, $request);
        $this->syncLegacyAttachment($exercise);

        return response()->json($exercise->load('options'), Response::HTTP_CREATED);
    }

    public function show(ClassExercise $classExercise)
    {
        $classExercise->load(['options', 'attendances.courseClass', 'courses']);
        $classExercise->loadCount(['submissions']);
        $classExercise->setAttribute(
            'average_score',
            $classExercise->submissions()->whereNotNull('score')->avg('score')
        );

        return response()->json($classExercise, Response::HTTP_OK);
    }

    public function update(Request $request, ClassExercise $classExercise)
    {
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:200',
            'description' => 'nullable|string',
            'type' => 'sometimes|required|in:multiple_choice,open_text,file_upload,custom_html',
            'instructions' => 'nullable|string',
            'custom_html' => 'nullable|string',
            'guide_text' => 'nullable|string',
            'min_files' => 'nullable|integer|min:0|max:100',
            'max_files' => 'nullable|integer|min:1|max:100',
            'points' => 'nullable|numeric|min:0',
            'options' => 'nullable|array|max:10',
            'options.*.id' => 'nullable|integer|exists:class_exercise_options,id',
            'options.*.option_text' => 'required_with:options|string',
            'options.*.is_correct' => 'nullable|boolean',
            'remove_attachment' => 'nullable|boolean',
            'clear_attachments' => 'nullable|boolean',
            'refresh_guide_pdf' => 'nullable|boolean',
            'drop_attachments' => 'nullable|array|max:20',
            'drop_attachments.*' => 'integer|min:0',
            'attachments' => 'nullable|array|max:20',
            'attachments.*' => 'file|max:51200',
        ]);

        $classExercise->update(collect($data)->only([
            'title', 'description', 'type', 'instructions', 'custom_html', 'guide_text',
            'min_files', 'max_files', 'points',
        ])->toArray());

        if (array_key_exists('options', $data) && $classExercise->type === 'multiple_choice') {
            $keepIds = collect($data['options'])->pluck('id')->filter()->all();
            $classExercise->options()->whereNotIn('id', $keepIds ?: [0])->delete();
            foreach (array_values($data['options']) as $i => $opt) {
                if (! empty($opt['id'])) {
                    ClassExerciseOption::where('id', $opt['id'])
                        ->where('class_exercise_id', $classExercise->id)
                        ->update([
                            'option_text' => $opt['option_text'],
                            'is_correct' => (bool) ($opt['is_correct'] ?? false),
                            'position' => $i,
                        ]);
                } else {
                    $classExercise->options()->create([
                        'option_text' => $opt['option_text'],
                        'is_correct' => (bool) ($opt['is_correct'] ?? false),
                        'position' => $i,
                    ]);
                }
            }
        }

        // Legacy single-file upload (replace semantics): the new file becomes
        // the primary attachment, the old primary file is deleted.
        if ($request->hasFile('attachment')) {
            $request->validate(['attachment' => 'file|max:20480']);
            $oldList = $classExercise->attachmentList();
            $oldLegacy = $classExercise->attachment_path;
            if ($oldLegacy) {
                Storage::disk('public')->delete($oldLegacy);
            }
            $file = $request->file('attachment');
            $path = $file->store('exercises/prompts', 'public');
            $new = ['path' => $path, 'name' => $file->getClientOriginalName(), 'size' => $file->getSize()];
            $rest = array_values(array_filter($oldList, fn ($f) => $f['path'] !== $oldLegacy));
            array_unshift($rest, $new);
            $classExercise->update([
                'attachment_path' => $path,
                'attachment_name' => $file->getClientOriginalName(),
                'attachments' => $rest,
            ]);
        } elseif ($request->boolean('remove_attachment')) {
            $oldList = $classExercise->attachmentList();
            $oldLegacy = $classExercise->attachment_path;
            if ($oldLegacy) {
                Storage::disk('public')->delete($oldLegacy);
            }
            $rest = array_values(array_filter($oldList, fn ($f) => $f['path'] !== $oldLegacy));
            $classExercise->update([
                'attachment_path' => null,
                'attachment_name' => null,
                'attachments' => $rest,
            ]);
        }

        if ($request->boolean('clear_attachments')) {
            foreach ($classExercise->fresh()->attachmentList() as $f) {
                Storage::disk('public')->delete($f['path']);
            }
            $classExercise->update(['attachments' => []]);
        } elseif (! empty($data['drop_attachments'])) {
            $list = $classExercise->fresh()->attachmentList();
            foreach ($data['drop_attachments'] as $idx) {
                if (isset($list[$idx])) {
                    Storage::disk('public')->delete($list[$idx]['path']);
                    unset($list[$idx]);
                }
            }
            $classExercise->update(['attachments' => array_values($list)]);
        }

        $this->appendAttachments($classExercise->fresh(), $request);
        $this->syncLegacyAttachment($classExercise->fresh());

        // Rebuild the embeddable guide PDF from the current attachments.
        if ($request->boolean('refresh_guide_pdf')) {
            $fresh = $classExercise->fresh();
            $pdfPath = \App\Services\ExerciseGuideService::locatePdf($fresh);
            if ($pdfPath) {
                $dest = \App\Services\ExerciseGuideService::materializePdf($fresh, $pdfPath);
                \App\Services\ExerciseGuideService::cleanup($pdfPath);
                if ($dest) {
                    $fresh->update(['guide_pdf_path' => $dest]);
                }
            }
        }

        return response()->json($classExercise->fresh()->load('options'), Response::HTTP_OK);
    }

    public function destroy(ClassExercise $classExercise)
    {
        foreach ($classExercise->attachmentList() as $f) {
            Storage::disk('public')->delete($f['path']);
        }
        $classExercise->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    /** Append newly uploaded `attachments[]` files to the exercise. */
    private function appendAttachments(ClassExercise $exercise, Request $request): void
    {
        if (! $request->hasFile('attachments')) {
            return;
        }
        $list = $exercise->attachmentList();
        foreach ((array) $request->file('attachments') as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $path = $file->store('exercises/prompts', 'public');
            $list[] = ['path' => $path, 'name' => $file->getClientOriginalName(), 'size' => $file->getSize()];
        }
        $exercise->update(['attachments' => $list]);
    }

    /** Keep the legacy single-attachment columns pointing at the first file. */
    private function syncLegacyAttachment(ClassExercise $exercise): void
    {
        $first = $exercise->attachmentList()[0] ?? null;
        $exercise->update([
            'attachment_path' => $first['path'] ?? null,
            'attachment_name' => $first['name'] ?? null,
        ]);
    }
}
