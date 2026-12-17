<?php

namespace App\Console\Commands;

use App\Models\Student;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MarkYesterdayAbsent extends Command
{
    protected $signature = 'attendance:mark-yesterday-absent {--date= : Optional YYYY-MM-DD date}';
    protected $description = 'Automatically mark active students as absent if they did not attend yesterday';

    public function handle(): int
    {
        $targetDate = $this->option('date')
            ? Carbon::parse($this->option('date'), 'Asia/Kolkata')->toDateString()
            : now('Asia/Kolkata')->subDay()->toDateString();

        // Sirf wahi active students jo target date ya usse pehle join hue hain
        $students = Student::where('status', 'active')
            ->where(function ($q) use ($targetDate) {
                $q->whereNull('admission_date')
                    ->orWhereDate('admission_date', '<=', $targetDate);
            })
            ->select('id', 'library_id')
            ->get();

        $markedCount = 0;

        foreach ($students as $student) {
            $exists = StudentAttendance::where('library_id', $student->library_id)
                ->where('student_id', $student->id)
                ->whereDate('attendance_date', $targetDate)
                ->exists();

            if (!$exists) {
                StudentAttendance::create([
                    'library_id'      => $student->library_id,
                    'student_id'      => $student->id,
                    'attendance_date' => $targetDate,
                    'status'          => 'absent',
                    'check_in_time'   => null,
                    'check_out_time'  => null,
                ]);
                $markedCount++;
            }
        }

        $this->info("Date {$targetDate}: {$markedCount} students marked as absent.");

        return self::SUCCESS;
    }
}
