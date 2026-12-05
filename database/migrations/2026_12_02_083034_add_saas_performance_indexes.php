<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->index(['library_id', 'status'], 'idx_students_lib_status');
            $table->index(['library_id', 'mobile'], 'idx_students_lib_mobile');
        });

        Schema::table('student_attendances', function (Blueprint $table) {
            $table->index(['library_id', 'attendance_date'], 'idx_att_lib_date');
            $table->index(['library_id', 'student_id', 'attendance_date'], 'idx_att_lib_stu_date');
        });

        Schema::table('student_payments', function (Blueprint $table) {
            $table->index(['library_id', 'payment_date'], 'idx_pay_lib_date');
            $table->index(['library_id', 'student_id', 'payment_status'], 'idx_pay_lib_stu_status');
        });

        Schema::table('seats', function (Blueprint $table) {
            $table->index(['library_id', 'status'], 'idx_seats_lib_status');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->index(['library_id', 'status', 'end_date'], 'idx_sub_lib_status_end');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('idx_students_lib_status');
            $table->dropIndex('idx_students_lib_mobile');
        });

        Schema::table('student_attendances', function (Blueprint $table) {
            $table->dropIndex('idx_att_lib_date');
            $table->dropIndex('idx_att_lib_stu_date');
        });

        Schema::table('student_payments', function (Blueprint $table) {
            $table->dropIndex('idx_pay_lib_date');
            $table->dropIndex('idx_pay_lib_stu_status');
        });

        Schema::table('seats', function (Blueprint $table) {
            $table->dropIndex('idx_seats_lib_status');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex('idx_sub_lib_status_end');
        });
    }
};
