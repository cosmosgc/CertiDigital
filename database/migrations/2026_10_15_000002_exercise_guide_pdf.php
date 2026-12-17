<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('class_exercises', function (Blueprint $table) {
            // public-storage path of the materialized guide PDF (embedded in the detail view)
            $table->string('guide_pdf_path')->nullable()->after('guide_text');
        });
    }

    public function down(): void
    {
        Schema::table('class_exercises', function (Blueprint $table) {
            $table->dropColumn('guide_pdf_path');
        });
    }
};
