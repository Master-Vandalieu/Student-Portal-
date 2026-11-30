<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('schedules', 'class_id')) {
                $table->unsignedBigInteger('class_id')->nullable();
            }
            if (! Schema::hasColumn('schedules', 'teacher_id')) {
                $table->unsignedBigInteger('teacher_id')->nullable();
            }
            if (! Schema::hasColumn('schedules', 'day_of_week')) {
                $table->string('day_of_week')->default('Mon - Fri');
            }
            if (! Schema::hasColumn('schedules', 'time_slot')) {
                $table->string('time_slot')->default('');
            }
            if (! Schema::hasColumn('schedules', 'subject')) {
                $table->string('subject')->default('');
            }
            if (! Schema::hasColumn('schedules', 'room')) {
                $table->string('room')->nullable();
            }
            if (! Schema::hasColumn('schedules', 'is_break')) {
                $table->boolean('is_break')->default(false);
            }
            if (! Schema::hasColumn('schedules', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0);
            }
        });
    }

    public function down(): void
    {
        //
    }
};