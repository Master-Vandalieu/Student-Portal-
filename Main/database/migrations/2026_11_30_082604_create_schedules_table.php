<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();$table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();$table->string('day_of_week')->default('Mon - Fri'); // e.g. Mon - Fri, Monday, etc.
            $table->string('time_slot');                         // e.g. 8:00 AM - 9:00 AM$table->string('subject');                           // e.g. Mathematics, Recess, Lunch Break
            $table->string('room')->nullable();$table->boolean('is_break')->default(false);
            $table->unsignedInteger('sort_order')->default(0);$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};