<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade1_term_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('term', 20);
            $table->string('school_year', 30)->default('2026-2027');
            $table->text('strengths')->nullable();
            $table->text('improvements')->nullable();
            $table->string('reading_literacy', 5)->nullable();
            $table->string('language', 5)->nullable();
            $table->string('mathematics', 5)->nullable();
            $table->string('gmrc', 5)->nullable();
            $table->string('makabansa', 5)->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'term', 'school_year'], 'grade1_report_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade1_term_reports');
    }
};