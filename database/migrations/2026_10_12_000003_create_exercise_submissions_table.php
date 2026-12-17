<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('class_exercise_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_exercise_id')->constrained('class_exercises')->cascadeOnDelete();
            $table->foreignId('course_class_attendance_id')->constrained('course_class_attendances')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('selected_option_id')->nullable()->constrained('class_exercise_options')->nullOnDelete();
            $table->text('open_answer')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            // payload sent by custom HTML/JS via API trigger
            $table->json('result_payload')->nullable();
            // started | submitted | graded
            $table->string('status', 20)->default('started');
            $table->decimal('score', 8, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(
                ['class_exercise_id', 'course_class_attendance_id', 'student_id'],
                'exercise_submission_unique'
            );
            $table->index(['student_id', 'status'], 'ex_sub_student_status');
            $table->index(['course_class_attendance_id', 'student_id'], 'ex_sub_att_student');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_exercise_submissions');
    }
};
