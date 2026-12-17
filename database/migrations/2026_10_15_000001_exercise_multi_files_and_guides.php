<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('class_exercises', function (Blueprint $table) {
            // multiple support files: [{path, name, size}]
            $table->json('attachments')->nullable()->after('attachment_name');
            // extracted guide (PDF) text shown as the exercise body
            $table->longText('guide_text')->nullable()->after('attachments');
            // per-exercise upload rules (vary per aula)
            $table->unsignedInteger('min_files')->default(1)->after('guide_text');
            $table->unsignedInteger('max_files')->nullable()->after('min_files');
        });

        Schema::table('class_exercise_submissions', function (Blueprint $table) {
            // multiple uploaded files: [{path, name, size}]
            $table->json('files')->nullable()->after('file_name');
        });

        // Backfill new JSON columns from the legacy single-file columns.
        foreach (\App\Models\ClassExercise::whereNotNull('attachment_path')->get() as $ex) {
            $ex->update([
                'attachments' => [
                    ['path' => $ex->attachment_path, 'name' => $ex->attachment_name, 'size' => null],
                ],
            ]);
        }
        foreach (\App\Models\ClassExerciseSubmission::whereNotNull('file_path')->get() as $sub) {
            $sub->update([
                'files' => [
                    ['path' => $sub->file_path, 'name' => $sub->file_name, 'size' => null],
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('class_exercise_submissions', function (Blueprint $table) {
            $table->dropColumn('files');
        });
        Schema::table('class_exercises', function (Blueprint $table) {
            $table->dropColumn(['attachments', 'guide_text', 'min_files', 'max_files']);
        });
    }
};
