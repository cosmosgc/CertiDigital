<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('class_exercises', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('description')->nullable();
            // multiple_choice | open_text | file_upload | custom_html
            $table->string('type', 30)->default('multiple_choice');
            $table->text('instructions')->nullable();
            // prompt file for download (e.g. PDF statement)
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            // custom HTML/JS exercise page
            $table->longText('custom_html')->nullable();
            $table->decimal('points', 8, 2)->default(10);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_exercises');
    }
};
