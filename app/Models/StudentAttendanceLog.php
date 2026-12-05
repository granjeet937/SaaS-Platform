<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAttendanceLog extends Model
{
    protected $fillable = [
        'library_id',
        'student_id',
        'attendance_date',
        'check_in_time',
        'check_out_time',
        'duration_minutes',
        'within_shift',
    ];

    protected $casts = [
        'attendance_date'  => 'date',
        'duration_minutes' => 'integer',
        'within_shift'     => 'boolean',
    ];

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
