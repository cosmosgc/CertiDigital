<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('course_exercises', function (Blueprint $table) {
            $table->string('track', 50)->nullable()->after('class_exercise_id');
            $table->index(['course_id', 'track', 'position'], 'course_exercises_track_pos_idx');
        });

        // Backfill existing rows to default track
        DB::table('course_exercises')->whereNull('track')->update(['track' => 'geral']);
    }

    public function down(): void
    {
        Schema::table('course_exercises', function (Blueprint $table) {
            $table->dropIndex('course_exercises_track_pos_idx');
            $table->dropColumn('track');
        });
    }
};
