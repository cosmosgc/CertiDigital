<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('class_exercise_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_exercise_id')->constrained('class_exercises')->cascadeOnDelete();
            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['class_exercise_id', 'position']);
        });

        Schema::create('attendance_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_class_attendance_id', 'att_ex_attendance_fk')->constrained('course_class_attendances')->cascadeOnDelete();
            $table->foreignId('class_exercise_id', 'att_ex_exercise_fk')->constrained('class_exercises')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['course_class_attendance_id', 'class_exercise_id'], 'attendance_exercise_unique');
            $table->index(['course_class_attendance_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_exercises');
        Schema::dropIfExists('class_exercise_options');
    }
};
