<?php

namespace App\Http\Controllers;

use App\Mail\LibraryNotificationMail;
use App\Models\LibraryShift;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentAttendanceLog;
use App\Models\StudentPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $library = $request->user()->library;
        abort_unless($library, 403, 'Library account not found.');

        $date = $request->query('date', now()->toDateString());
        $search = trim((string) $request->query('search', ''));
        $filter = trim((string) $request->query('filter', 'all'));
        $shiftId = trim((string) $request->query('shift_id', 'all'));

        $shifts = LibraryShift::where('library_id', $library->id)
            ->where('status', true)
            ->orderBy('start_time')
            ->orderBy('duration_hours')
            ->get();

        $studentsQuery = Student::where('library_id', $library->id)
            ->where('status', 'active')
            ->with(['seat', 'shift'])
            ->orderBy('name');

        if ($shiftId !== 'all' && is_numeric($shiftId)) {
            $studentsQuery->where('shift_id', (int) $shiftId);
        }

        if ($search !== '') {
            $studentsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('student_code', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        $activeStudents = $studentsQuery->get();

        $attendancesByStudent = StudentAttendance::where('library_id', $library->id)
            ->whereDate('attendance_date', $date)
            ->get()
            ->keyBy('student_id');

        $logsByStudent = StudentAttendanceLog::where('library_id', $library->id)
            ->whereDate('attendance_date', $date)
            ->orderBy('id')
            ->get()
            ->groupBy('student_id');

        $presentCount = 0;
        $insideNowCount = 0;
        $absentCount = 0;

        $rows = $activeStudents->map(function ($student) use ($attendancesByStudent, $logsByStudent, &$presentCount, &$insideNowCount, &$absentCount) {
            $att = $attendancesByStudent->get($student->id);
            $logs = $logsByStudent->get($student->id, collect());

            if ($att && $att->status === 'present') {
                $presentCount++;
                if (empty($att->check_out_time)) {
                    $insideNowCount++;
                }
            } elseif ($att && $att->status === 'absent') {
                $absentCount++;
            }

            return (object) [
                'student'    => $student,
                'attendance' => $att,
                'logs'       => $logs,
                'total_mins' => (int) $logs->sum('duration_minutes'),
            ];
        });

        $unmarkedCount = max(0, $activeStudents->count() - ($presentCount + $absentCount));

        if ($filter === 'present') {
            $rows = $rows->filter(fn($r) => $r->attendance && $r->attendance->status === 'present')->values();
        } elseif ($filter === 'inside') {
            $rows = $rows->filter(fn($r) => $r->attendance && $r->attendance->status === 'present' && empty($r->attendance->check_out_time))->values();
        } elseif ($filter === 'absent') {
            $rows = $rows->filter(fn($r) => $r->attendance && $r->attendance->status === 'absent')->values();
        } elseif ($filter === 'unmarked') {
            $rows = $rows->filter(fn($r) => !$r->attendance)->values();
        }

        return view('library.attendance.attendance', compact(
            'rows',
            'date',
            'search',
            'filter',
            'shiftId',
            'shifts',
            'presentCount',
            'insideNowCount',
            'absentCount',
            'unmarkedCount'
        ));
    }

    public function checkIn(Request $request, $studentId)
    {
        $library = $request->user()->library;
        abort_unless($library, 403, 'Library account not found.');

        $student = Student::where('library_id', $library->id)
            ->with(['seat', 'shift'])
            ->findOrFail($studentId);

        $date = $request->input('attendance_date', now()->toDateString());
        $nowTime = now()->format('H:i:s');

        $this->recordCheckInSession($library, $student, $date, $nowTime);
        $this->sendFeeDueReminderIfNeeded($library, $student);

        return redirect()->back()->with('success', $student->name . ' checked in.');
    }

    public function checkOut(Request $request, $studentId)
    {
        $library = $request->user()->library;
        abort_unless($library, 403, 'Library account not found.');

        $student = Student::where('library_id', $library->id)
            ->with(['seat', 'shift'])
            ->findOrFail($studentId);

        $date = $request->input('attendance_date', now()->toDateString());
        $nowTime = now()->format('H:i:s');

        $summary = $this->recordCheckOutSession($library, $student, $date, $nowTime);

        return redirect()->back()->with('success', "{$student->name} checked out ({$summary['session_duration']}).");
    }

    public function markAbsent(Request $request, $studentId)
    {
        $library = $request->user()->library;
        abort_unless($library, 403, 'Library account not found.');

        $student = Student::where('library_id', $library->id)->findOrFail($studentId);
        $date = $request->input('attendance_date', now()->toDateString());

        StudentAttendance::updateOrCreate(
            [
                'library_id'      => $library->id,
                'student_id'      => $student->id,
                'attendance_date' => $date,
            ],
            [
                'status'         => 'absent',
                'check_in_time'  => null,
                'check_out_time' => null,
            ]
        );

        return redirect()->back()->with('success', $student->name . ' marked absent.');
    }

    public function markAllPresent(Request $request)
    {
        $library = $request->user()->library;
        abort_unless($library, 403, 'Library account not found.');

        $date = $request->input('attendance_date', now()->toDateString());
        $shiftId = $request->input('shift_id', 'all');
        $nowTime = now()->format('H:i:s');

        $studentsQuery = Student::where('library_id', $library->id)
            ->where('status', 'active')
            ->with(['seat', 'shift']);

        if ($shiftId !== 'all' && is_numeric($shiftId)) {
            $studentsQuery->where('shift_id', (int) $shiftId);
        }

        $activeStudents = $studentsQuery->get();

        $alreadyMarkedIds = StudentAttendance::where('library_id', $library->id)
            ->whereDate('attendance_date', $date)
            ->pluck('student_id')
            ->toArray();

        $unmarkedStudents = $activeStudents->whereNotIn('id', $alreadyMarkedIds);

        foreach ($unmarkedStudents as $st) {
            $this->recordCheckInSession($library, $st, $date, $nowTime);
        }

        return redirect()->back()->with('success', $unmarkedStudents->count() . ' unmarked students checked in.');
    }

    public function kiosk(Request $request)
    {
        $library = $request->user()->library;
        abort_unless($library, 403, 'Library account not found.');

        $request->session()->put('kiosk_locked', true);

        return view('library.attendance.kiosk', compact('library'));
    }

    private function isWithinShiftWindow(?LibraryShift $shift): bool
    {
        if (!$shift || !$shift->start_time || !$shift->end_time || $shift->duration_hours >= 24) {
            return true;
        }

        $nowMin = now()->hour * 60 + now()->minute;
        $startMin = Carbon::parse($shift->start_time)->hour * 60 + Carbon::parse($shift->start_time)->minute;
        $endMin = Carbon::parse($shift->end_time)->hour * 60 + Carbon::parse($shift->end_time)->minute;

        $graceStart = ($startMin - 30 + 1440) % 1440;

        if ($graceStart < $endMin) {
            return $nowMin >= $graceStart && $nowMin <= $endMin;
        }

        return $nowMin >= $graceStart || $nowMin <= $endMin;
    }

    public function kioskSearch(Request $request)
    {
        $library = $request->user()->library;
        abort_unless($library, 403, 'Library account not found.');

        $digits = preg_replace('/\D/', '', (string) $request->query('q', ''));

        if (strlen($digits) < 4) {
            return response()->json(['students' => []]);
        }

        $today = now()->toDateString();

        $students = Student::where('library_id', $library->id)
            ->where('status', 'active')
            ->where('mobile', 'like', $digits . '%')
            ->with(['seat', 'shift'])
            ->orderBy('name')
            ->limit(8)
            ->get();

        $attendances = StudentAttendance::where('library_id', $library->id)
            ->whereDate('attendance_date', $today)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $results = $students->map(function ($st) use ($attendances) {
            $att = $attendances->get($st->id);

            $state = 'not_checked_in';
            if ($att && $att->status === 'present' && empty($att->check_out_time)) {
                $state = 'inside';
            } elseif ($att && $att->status === 'present' && !empty($att->check_out_time)) {
                $state = 'checked_out';
            }

            $rawMobile = preg_replace('/\D/', '', (string) $st->mobile);
            $maskedMobile = strlen($rawMobile) >= 6
                ? substr($rawMobile, 0, 4) . '****' . substr($rawMobile, -2)
                : $st->mobile;

            $shiftTiming = null;
            if ($st->shift && $st->shift->start_time && $st->shift->end_time) {
                $shiftTiming = Carbon::parse($st->shift->start_time)->format('h:i A')
                    . ' - ' . Carbon::parse($st->shift->end_time)->format('h:i A');
            }

            return [
                'id'             => $st->id,
                'name'           => $st->name,
                'student_code'   => $st->student_code,
                'photo_url'      => $st->photo ? route('students.photo', $st->id) : null,
                'masked_mobile'  => $maskedMobile,
                'seat'           => $st->seat ? $st->seat->seat_number : 'No Seat',
                'shift_name'     => $st->shift?->shift_name ?? 'No Shift',
                'shift_timing'   => $shiftTiming,
                'state'          => $state,
                'check_in_time'  => ($att && $att->check_in_time)
                    ? Carbon::parse($att->check_in_time)->format('h:i A')
                    : null,
                'check_out_time' => ($att && $att->check_out_time)
                    ? Carbon::parse($att->check_out_time)->format('h:i A')
                    : null,
            ];
        });

        return response()->json(['students' => $results]);
    }
    public function kioskPunch(Request $request, $studentId)
    {
        $library = $request->user()->library;
        abort_unless($library, 403, 'Library account not found.');

        $student = Student::where('library_id', $library->id)
            ->where('status', 'active')
            ->with(['shift', 'seat'])
            ->findOrFail($studentId);

        $today = now()->toDateString();
        $nowTime = now()->format('H:i:s');
        $formattedTime = now()->format('h:i A');

        $attendance = StudentAttendance::where('library_id', $library->id)
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', $today)
            ->first();

        // 1. Agar pehle se inside hai to Check-Out record karein
        if ($attendance && $attendance->status === 'present' && empty($attendance->check_out_time)) {
            $summary = $this->recordCheckOutSession($library, $student, $today, $nowTime);

            return response()->json([
                'ok'      => true,
                'action'  => 'check_out',
                'message' => "Goodbye {$student->name}! Checked Out at {$formattedTime} (Session: {$summary['session_duration']}, Today Total: {$summary['today_total']})",
            ]);
        }

        // 2. Check-In se PEHLE Shift Window (30 min early grace + shift duration) check karein
        if (!$this->isWithinShiftWindow($student->shift)) {
            $sTime = Carbon::parse($student->shift->start_time)->format('h:i A');
            $eTime = Carbon::parse($student->shift->end_time)->format('h:i A');
            $allowedFrom = Carbon::parse($student->shift->start_time)->subMinutes(30)->format('h:i A');

            return response()->json([
                'ok'      => false,
                'reason'  => 'outside_shift',
                'message' => "Check-In Blocked! {$student->name}, your shift is {$student->shift->shift_name} ({$sTime} – {$eTime}). You can check in starting from {$allowedFrom} (30 mins before shift).",
            ], 422);
        }

        // 3. Valid Shift Window ke andar hai to Check-In record karein
        $this->recordCheckInSession($library, $student, $today, $nowTime);
        $this->sendFeeDueReminderIfNeeded($library, $student);

        return response()->json([
            'ok'      => true,
            'action'  => 'check_in',
            'message' => "Welcome {$student->name}! Checked In at {$formattedTime}",
        ]);
    }

    public function kioskUnlock(Request $request)
    {
        $user = $request->user();
        $throttleKey = 'kiosk-unlock:' . $user->id . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return response()->json([
                'ok'      => false,
                'message' => "Too many wrong attempts. Try again in {$seconds}s.",
            ], 429);
        }

        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (!Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            return response()->json([
                'ok'      => false,
                'message' => 'Incorrect admin password!',
            ], 422);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->forget('kiosk_locked');

        return response()->json([
            'ok'       => true,
            'redirect' => '/library/attendance',
        ]);
    }

    /**
     * Core Check-In Session Recorder + Check-In Email
     */
    private function recordCheckInSession($library, Student $student, string $date, string $nowTime): void
    {
        $attendance = StudentAttendance::where('library_id', $library->id)
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', $date)
            ->first();

        if ($attendance) {
            $attendance->update([
                'status'         => 'present',
                'check_in_time'  => $attendance->check_in_time ?: $nowTime,
                'check_out_time' => null,
            ]);
        } else {
            StudentAttendance::create([
                'library_id'      => $library->id,
                'student_id'      => $student->id,
                'attendance_date' => $date,
                'check_in_time'   => $nowTime,
                'status'          => 'present',
            ]);
        }

        $openLog = StudentAttendanceLog::where('library_id', $library->id)->where('student_id', $student->id)->whereDate('attendance_date', $date)->whereNull('check_out_time')->latest('id')->first();

        $withinShift = $this->isWithinShiftWindow($student->shift);

        if (!$openLog) {
            StudentAttendanceLog::create([
                'library_id'      => $library->id,
                'student_id'      => $student->id,
                'attendance_date' => $date,
                'check_in_time'   => $nowTime,
                'within_shift'    => $withinShift ? 1 : 0,
            ]);
        }

        $sessionNumber = StudentAttendanceLog::where('library_id', $library->id)
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', $date)
            ->count();

        if (!empty($student->email)) {
            $formattedIn = Carbon::parse($nowTime)->format('h:i A');
            $shiftLabel = $student->shift?->shift_name ?? 'Standard';
            $shiftStatus = $withinShift ? 'On-Time (Within Shift)' : 'Outside Scheduled Shift';

            try {
                Mail::to($student->email)->send(new LibraryNotificationMail([
                    'subject'        => "Checked In at {$formattedIn} (Session #{$sessionNumber}) — {$library->library_name}",
                    'library_name'   => $library->library_name,
                    'recipient_name' => $student->name,
                    'badge_text'     => 'CHECK-IN CONFIRMED',
                    'badge_color'    => '#16a34a',
                    'intro_message'  => "Welcome to {$library->library_name}! Your study session (#{$sessionNumber}) has started.",
                    'details'        => [
                        'Student Name'  => $student->name,
                        'Student ID'    => $student->student_code ?? 'N/A',
                        'Seat Number'   => $student->seat?->seat_number ?? 'Assigned',
                        'Date'          => Carbon::parse($date)->format('d M Y'),
                        'Check-In Time' => $formattedIn,
                        'Session No.'   => "Session #{$sessionNumber}",
                        'Shift'         => "{$shiftLabel} ({$shiftStatus})",
                    ],
                    'footer_note'    => 'Remember to punch out at the reception kiosk when stepping out or leaving.',
                ]));
            } catch (\Throwable $e) {
                Log::warning("Check-in mail failed for student ID {$student->id}: " . $e->getMessage());
            }
        }
    }

    private function recordCheckOutSession($library, Student $student, string $date, string $nowTime): array
    {
        $attendance = StudentAttendance::where('library_id', $library->id)->where('student_id', $student->id)->whereDate('attendance_date', $date)->first();
        $fallbackInTime = $attendance?->check_in_time ?: $nowTime;

        if ($attendance) {
            $attendance->update([
                'status'         => 'present',
                'check_in_time'  => $fallbackInTime,
                'check_out_time' => $nowTime,
            ]);
        } else {
            StudentAttendance::create([
                'library_id'      => $library->id,
                'student_id'      => $student->id,
                'attendance_date' => $date,
                'check_in_time'   => $nowTime,
                'check_out_time'  => $nowTime,
                'status'          => 'present',
            ]);
        }

        // Find open log session
        $openLog = StudentAttendanceLog::where('library_id', $library->id)->where('student_id', $student->id)->whereDate('attendance_date', $date)->whereNull('check_out_time')->latest('id')->first();

        $sessionInTime = $openLog ? $openLog->check_in_time : $fallbackInTime;

        $inCarbon = Carbon::parse($date . ' ' . $sessionInTime);
        $outCarbon = Carbon::parse($date . ' ' . $nowTime);
        if ($outCarbon->lt($inCarbon)) {
            $outCarbon->addDay(); // Midnight crossing support
        }

        $sessionMinutes = max(1, (int) $inCarbon->diffInMinutes($outCarbon));

        if ($openLog) {
            $openLog->update([
                'check_out_time'   => $nowTime,
                'duration_minutes' => $sessionMinutes,
            ]);
        } else {
            StudentAttendanceLog::create([
                'library_id'      => $library->id,
                'student_id'      => $student->id,
                'attendance_date' => $date,
                'check_in_time'   => $sessionInTime,
                'check_out_time'  => $nowTime,
                'duration_minutes' => $sessionMinutes,
                'within_shift'    => $this->isWithinShiftWindow($student->shift) ? 1 : 0,
            ]);
        }

        $allLogsToday = StudentAttendanceLog::where('library_id', $library->id)
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', $date)
            ->orderBy('id')
            ->get();

        $totalMinutesToday = (int) $allLogsToday->sum('duration_minutes');
        $sessionDurationText = $this->formatDuration($sessionMinutes);
        $todayTotalText = $this->formatDuration($totalMinutesToday);

        // Build clean history summary line (e.g., "09:00 AM–11:15 AM (2h 15m), 12:00 PM–02:30 PM (2h 30m)")
        $historyLines = $allLogsToday->map(function ($log, $idx) {
            $s = Carbon::parse($log->check_in_time)->format('h:i A');
            $e = $log->check_out_time ? Carbon::parse($log->check_out_time)->format('h:i A') : 'Inside';
            $d = $this->formatDuration((int) $log->duration_minutes);
            return '#' . ($idx + 1) . ": {$s} - {$e} ({$d})";
        })->implode(' | ');

        if (!empty($student->email)) {
            $formattedIn = Carbon::parse($sessionInTime)->format('h:i A');
            $formattedOut = Carbon::parse($nowTime)->format('h:i A');

            try {
                Mail::to($student->email)->send(new LibraryNotificationMail([
                    'subject'        => "Checked Out ({$sessionDurationText} studied) — {$library->library_name}",
                    'library_name'   => $library->library_name,
                    'recipient_name' => $student->name,
                    'badge_text'     => 'CHECK-OUT SUMMARY',
                    'badge_color'    => '#0284c7',
                    'intro_message'  => "You have checked out from {$library->library_name}. Here is your study duration summary for today:",
                    'details'        => [
                        'Student Name'          => $student->name,
                        'Student ID'            => $student->student_code ?? 'N/A',
                        'Seat Number'           => $student->seat?->seat_number ?? 'Assigned',
                        'Date'                  => Carbon::parse($date)->format('d M Y'),
                        'Session In / Out'      => "{$formattedIn} → {$formattedOut}",
                        'This Session Duration' => $sessionDurationText,
                        'Total Time Today'      => $todayTotalText,
                        'Today Visit Log'       => $historyLines,
                    ],
                    'footer_note'    => 'If you stepped out for a break, simply check in again when you return.',
                ]));
            } catch (\Throwable $e) {
                Log::warning("Check-out mail failed for student ID {$student->id}: " . $e->getMessage());
            }
        }

        return [
            'session_duration' => $sessionDurationText,
            'today_total'      => $todayTotalText,
        ];
    }

    private function formatDuration(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes . ' min' . ($minutes === 1 ? '' : 's');
        }

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        $hText = $hours . ' hr' . ($hours === 1 ? '' : 's');
        return $mins > 0 ? "{$hText} {$mins} mins" : $hText;
    }

    private function sendFeeDueReminderIfNeeded($library, Student $student): void
    {
        if (empty($student->email)) {
            return;
        }

        $today = now()->startOfDay();

        $dueDate = null;
        foreach (['next_due_date', 'fee_due_date', 'valid_till', 'expiry_date'] as $col) {
            if (!empty($student->{$col})) {
                $dueDate = Carbon::parse($student->{$col})->startOfDay();
                break;
            }
        }

        if (!$dueDate) {
            $lastPaidDate = StudentPayment::where('library_id', $library->id)
                ->where('student_id', $student->id)
                ->whereIn('payment_status', ['paid', 'completed', 'success'])
                ->max('payment_date');

            $cycleStartFallback = $lastPaidDate ?? $student->joining_date ?? $student->created_at;
            if (!$cycleStartFallback) {
                return;
            }
            $dueDate = Carbon::parse($cycleStartFallback)->startOfDay()->addDays(30);
        }

        $cycleStart = $dueDate->copy()->subDays(30);
        $daysLeft = (int) $today->diffInDays($dueDate, false);

        if ($daysLeft > 2) {
            return;
        }

        $cacheKey = 'fee_due_mail_sent:' . $student->id . ':' . $today->toDateString();
        if (!Cache::add($cacheKey, true, now()->endOfDay())) {
            return;
        }

        $totalFee = (float) ($student->monthly_fee ?? $student->fee_amount ?? $student->total_fee ?? 0);

        $paidAmount = (float) StudentPayment::where('library_id', $library->id)
            ->where('student_id', $student->id)
            ->whereIn('payment_status', ['paid', 'completed', 'success'])
            ->whereDate('payment_date', '>=', $cycleStart->toDateString())
            ->whereDate('payment_date', '<=', $dueDate->toDateString())
            ->sum('amount');

        $balanceDue = max(0, $totalFee - $paidAmount);

        $statusLabel = match (true) {
            $daysLeft === 2 => '2 Days Remaining',
            $daysLeft === 1 => '1 Day Remaining (Due Tomorrow)',
            $daysLeft === 0 => 'Due Today',
            default         => 'Overdue by ' . abs($daysLeft) . ' Day(s)',
        };

        $details = [
            'Student Name'       => $student->name,
            'Student ID'         => $student->student_code ?? 'N/A',
            'Seat Number'        => $student->seat?->seat_number ?? 'Assigned',
            'Current Cycle'      => $cycleStart->format('d M') . ' – ' . $dueDate->format('d M Y'),
            'Cycle Status'       => $statusLabel,
            'Total Cycle Fee'    => '₹' . number_format($totalFee, 2),
            'Paid (This Cycle)'  => '₹' . number_format($paidAmount, 2),
            'Balance Due (Baki)' => '₹' . number_format($balanceDue, 2),
        ];

        $introMsg = $balanceDue > 0
            ? "Your 30-day fee cycle ends on {$dueDate->format('d M Y')} ({$statusLabel}). You have paid ₹" . number_format($paidAmount, 0) . " in this cycle, and ₹" . number_format($balanceDue, 0) . " is still pending."
            : "Your 30-day fee cycle ends on {$dueDate->format('d M Y')} ({$statusLabel}). Please renew your next cycle fee of ₹" . number_format($totalFee, 0) . " on time to retain your seat.";

        try {
            Mail::to($student->email)->send(new LibraryNotificationMail([
                'subject'        => "Fee Reminder: ₹" . number_format($balanceDue > 0 ? $balanceDue : $totalFee, 0) . " Due ({$statusLabel}) — {$library->library_name}",
                'library_name'   => $library->library_name,
                'recipient_name' => $student->name,
                'badge_text'     => 'FEE CYCLE REMINDER',
                'badge_color'    => $daysLeft <= 0 ? '#dc2626' : '#f59e0b',
                'intro_message'  => $introMsg,
                'details'        => $details,
                'footer_note'    => "Thank you for studying at {$library->library_name}. Please ignore if already cleared.",
            ]));
        } catch (\Throwable $e) {
            Cache::forget($cacheKey);
            Log::warning("Fee reminder mail failed for student ID {$student->id}: " . $e->getMessage());
        }
    }
}
