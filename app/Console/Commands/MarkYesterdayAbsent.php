<?php

namespace App\Console\Commands;

use App\Http\Controllers\AttendanceController;
use App\Mail\LibraryNotificationMail;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MarkYesterdayAbsent extends Command
{
    protected $signature = 'attendance:mark-yesterday-absent {--date= : Optional YYYY-MM-DD date}';
    protected $description = 'Auto check-out students who forgot to check out, mark absent those who did not attend, and email super_admin';

    public function handle(): int
    {
        $targetDate = $this->option('date')
            ? Carbon::parse($this->option('date'), 'Asia/Kolkata')->toDateString()
            : now('Asia/Kolkata')->subDay()->toDateString();

        $attendanceController = app(AttendanceController::class);
        $openAttendances = StudentAttendance::whereDate('attendance_date', $targetDate)
            ->where('status', 'present')
            ->whereNull('check_out_time')
            ->with(['student.library', 'student.seat', 'student.shift'])
            ->get();

        $autoCheckOutCount = 0;

        foreach ($openAttendances as $att) {
            $student = $att->student;
            $library = $student?->library;

            if (!$student || !$library || $student->status !== 'active') {
                continue;
            }

            $autoOutTime = $student->shift?->end_time
                ? Carbon::parse($student->shift->end_time)->format('H:i:s')
                : '23:59:00';

            try {
                $attendanceController->recordCheckOutSession(
                    $library,
                    $student,
                    $targetDate,
                    $autoOutTime
                );

                $attendanceController->sendFeeDueReminderIfNeeded($library, $student);
                $autoCheckOutCount++;
            } catch (\Throwable $e) {
                Log::warning("Auto check-out failed for student ID {$student->id} on {$targetDate}: " . $e->getMessage());
            }
        }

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

        $summaryMsg = "Date {$targetDate}: {$autoCheckOutCount} students auto checked-out, {$markedCount} students marked as absent.";
        $this->info($summaryMsg);

        // 3. SUPER ADMIN CONFIRMATION MAIL
        $superAdminEmails = User::where('role', 'super_admin')
            ->whereNotNull('email')
            ->pluck('email')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($superAdminEmails) && config('mail.cc_address')) {
            $superAdminEmails = [config('mail.cc_address')];
        }

        if (!empty($superAdminEmails)) {
            try {
                Mail::to($superAdminEmails)->send(new LibraryNotificationMail([
                    'subject'            => "Cron Job Report: Attendance ({$targetDate}) — LMSP",
                    'library_name'       => 'LMSP System',
                    'recipient_name'     => 'Super Admin',
                    'badge_text'         => 'CRON JOB REPORT',
                    'badge_color'        => '#198754',
                    'intro_message'      => 'Daily attendance cron job successfully run hua hai. Summary neeche di gayi hai:',
                    'details'            => [
                        'Target Date'       => $targetDate,
                        'Auto Checked-Out'  => $autoCheckOutCount . ' students',
                        'Marked Absent'     => $markedCount . ' students',
                        'Executed At (IST)' => now('Asia/Kolkata')->format('d M Y, h:i:s A'),
                    ],
                    'footer_note'        => 'This is an automated cron job confirmation email from LMSP.',
                    'include_default_cc' => false,
                ]));
            } catch (\Throwable $e) {
                Log::warning("Cron summary mail failed: " . $e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
