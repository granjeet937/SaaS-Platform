<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('library_id')->constrained('libraries')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->time('check_in_time');
            $table->time('check_out_time')->nullable();
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->boolean('within_shift')->default(true);
            $table->timestamps();

            $table->index(['library_id', 'student_id', 'attendance_date'], 'idx_lib_stu_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_attendance_logs');
    }
};
