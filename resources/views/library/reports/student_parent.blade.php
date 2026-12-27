@extends('layouts.library')

@section('title', 'Parent Report — ' . $student->name)

@section('content')
    <style>
        .pr-mobile-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
        }

        @media print {

            .sidebar,
            .topbar,
            .no-print {
                display: none !important;
            }

            .main-content,
            .content-wrapper,
            .container-fluid {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            .card {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
            }
        }
    </style>

    <div class="container-fluid px-2 px-md-3 py-2" style="max-width: 1050px;">

        {{-- Top Navigation & Print/WhatsApp Actions --}}
        <div
            class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center mb-3 gap-2 no-print">
            <a href="/library/reports?tab=students" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Student Report
            </a>

            @php
                $waMessage =
                    "Hello! Student Progress & Fee Report for *{$student->name}* ({$library->library_name}):\n" .
                    '• Period: ' .
                    \Carbon\Carbon::parse($fromDate)->format('d M Y') .
                    ' to ' .
                    \Carbon\Carbon::parse($toDate)->format('d M Y') .
                    "\n" .
                    "• Present Days: {$presentCount} | Absent Days: {$absentCount} ({$attendancePercent}%)\n" .
                    '• Total Study Time: ' .
                    ($totalStudyFormatted ?? '0m') .
                    "\n" .
                    '• Total Fee Paid: ₹' .
                    number_format($totalPaid, 0) .
                    "\n" .
                    '• Pending Balance: ₹' .
                    number_format($balanceDue, 0);
                $targetPhone = preg_replace('/\D/', '', (string) ($student->guardian_mobile ?: $student->mobile));
                if (strlen($targetPhone) === 10) {
                    $targetPhone = '91' . $targetPhone;
                }
            @endphp

            <div class="d-flex gap-2">
                @if ($targetPhone)
                    <a href="https://wa.me/{{ $targetPhone }}?text={{ urlencode($waMessage) }}" target="_blank"
                        class="btn btn-success btn-sm flex-fill flex-sm-grow-0">
                        <i class="fa-brands fa-whatsapp me-1"></i> Send to Parent
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="btn btn-dark btn-sm flex-fill flex-sm-grow-0">
                    <i class="fa-solid fa-print me-1"></i> Print Statement
                </button>
            </div>
        </div>

        {{-- Date Filter Bar --}}
        <div class="card border-0 shadow-sm rounded-3 mb-3 no-print">
            <div class="card-body py-2 px-3">
                <form method="GET" action="/library/reports/student/{{ $student->id }}" class="row g-2 align-items-end">
                    <div class="col-6 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Attendance From</label>
                        <input type="date" name="from_date" class="form-control form-control-sm"
                            value="{{ $fromDate }}">
                    </div>
                    <div class="col-6 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Attendance To</label>
                        <input type="date" name="to_date" class="form-control form-control-sm"
                            value="{{ $toDate }}">
                    </div>
                    <div class="col-12 col-sm-4">
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                            <i class="fa-solid fa-filter me-1"></i> Apply Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Printable Parent Report Sheet --}}
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-3">
            {{-- Letterhead --}}
            <div class="bg-primary text-white p-3 p-md-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-uppercase opacity-75 fw-semibold" style="font-size: 0.72rem;">
                            Student Attendance & Fee Statement
                        </div>
                        <h4 class="fw-bold mb-1 fs-5 fs-md-4">{{ $library->library_name ?? 'Study Library' }}</h4>
                        <div class="small opacity-75">
                            {{ $library->address ?? '' }}{{ $library->city ? ', ' . $library->city : '' }}
                        </div>
                    </div>
                    <div class="text-start text-sm-end small flex-shrink-0">
                        <div><strong>Generated:</strong> {{ now()->format('d M Y') }}</div>
                        <div><strong>Period:</strong> {{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }} –
                            {{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}</div>
                    </div>
                </div>
            </div>

            <div class="card-body p-3 p-md-4">
                {{-- Student & Guardian Profile Strip --}}
                <div class="row g-2 g-md-3 bg-light rounded-3 p-2 p-md-3 mb-3 border mx-0">
                    <div class="col-6 col-md-3">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">Student Name</small>
                        <strong class="small">{{ $student->name }}</strong>
                        <div class="text-muted" style="font-size: 0.7rem;">{{ $student->student_code }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">Guardian / Parent</small>
                        <strong class="small">{{ $student->guardian_name ?: '—' }}</strong>
                        <div class="text-muted" style="font-size: 0.7rem;">
                            {{ $student->guardian_mobile ?: $student->mobile }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">Assigned Seat</small>
                        <strong class="small">{{ $student->seat?->seat_number ?? 'Not Assigned' }}</strong>
                    </div>
                    <div class="col-6 col-md-3">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">Admission Date</small>
                        <strong class="small">{{ $student->admission_date?->format('d M Y') ?? '—' }}</strong>
                    </div>
                </div>

                {{-- Summary KPIs --}}
                <div class="row g-2 mb-3 mb-md-4">
                    <div class="col-6 col-md-3">
                        <div class="border rounded-3 p-2 p-md-3 text-center h-100">
                            <small class="text-muted d-block" style="font-size: 0.72rem;">Present / Absent</small>
                            <div class="fw-bold fs-6 fs-md-5">
                                <span class="text-success">{{ $presentCount }}P</span>
                                <span class="text-muted mx-1">/</span>
                                <span class="text-danger">{{ $absentCount }}A</span>
                            </div>
                            <small class="text-muted" style="font-size: 0.7rem;">{{ $attendancePercent }}%
                                regularity</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded-3 p-2 p-md-3 text-center h-100">
                            <small class="text-muted d-block" style="font-size: 0.72rem;">Total Study Time</small>
                            <div class="fw-bold fs-5 fs-md-4 text-info-emphasis">{{ $totalStudyFormatted ?? '0m' }}</div>
                            <small class="text-muted" style="font-size: 0.7rem;">Inside library</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded-3 p-2 p-md-3 text-center h-100">
                            <small class="text-muted d-block" style="font-size: 0.72rem;">Total Fee Paid</small>
                            <div class="fw-bold fs-5 fs-md-4 text-primary">₹{{ number_format($totalPaid, 0) }}</div>
                            <small class="text-muted" style="font-size: 0.7rem;">Monthly:
                                ₹{{ number_format($monthlyFee, 0) }}</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded-3 p-2 p-md-3 text-center h-100">
                            <small class="text-muted d-block" style="font-size: 0.72rem;">Balance Due</small>
                            <div class="fw-bold fs-5 fs-md-4 {{ $balanceDue > 0 ? 'text-danger' : 'text-success' }}">
                                ₹{{ number_format($balanceDue, 0) }}
                            </div>
                            <small class="text-muted" style="font-size: 0.7rem;">Due:
                                {{ $nextDueDate->format('d M Y') }}</small>
                        </div>
                    </div>
                </div>

                {{-- Two-Column Detail --}}
                <div class="row g-3 g-md-4">
                    {{-- Left: Date-by-Date Attendance & Session Duration Log --}}
                    <div class="col-12 col-lg-7">
                        <h6 class="fw-bold mb-2 small">
                            <i class="fa-solid fa-calendar-check text-primary me-1"></i> Date-Wise Attendance & Study Log
                        </h6>

                        {{-- MOBILE CARDS (Attendance) --}}
                        <div class="d-md-none d-print-none">
                            @forelse ($attendances as $att)
                                @php
                                    $dateKey = $att->attendance_date->toDateString();
                                    $dayLogs = isset($logsByDate) ? $logsByDate->get($dateKey, collect()) : collect();
                                    $dayMins = (int) $dayLogs->sum('duration_minutes');
                                    $dayHours = intdiv($dayMins, 60);
                                    $dayRemMins = $dayMins % 60;
                                    $dayDurationLabel =
                                        $dayMins > 0
                                            ? ($dayHours > 0
                                                ? "{$dayHours}h {$dayRemMins}m"
                                                : "{$dayRemMins}m")
                                            : '—';
                                @endphp
                                <div class="pr-mobile-card p-2 px-3 mb-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span
                                                class="fw-bold small">{{ $att->attendance_date->format('d M Y') }}</span>
                                            <span class="text-muted"
                                                style="font-size: 0.7rem;">({{ $att->attendance_date->format('D') }})</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            @if ($att->status === 'present')
                                                <span class="badge bg-success-subtle text-success">Present</span>
                                                <span class="fw-bold text-primary small">{{ $dayDurationLabel }}</span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger">Absent</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($att->status === 'present' && ($dayLogs->isNotEmpty() || $att->check_in_time))
                                        <div class="text-muted mt-1 pt-1 border-top" style="font-size: 0.74rem;">
                                            @if ($dayLogs->isNotEmpty())
                                                @foreach ($dayLogs as $idx => $lg)
                                                    <span class="me-2 d-inline-block">
                                                        <strong class="text-dark">#{{ $idx + 1 }}:</strong>
                                                        {{ \Carbon\Carbon::parse($lg->check_in_time)->format('h:i A') }}
                                                        –
                                                        {{ $lg->check_out_time ? \Carbon\Carbon::parse($lg->check_out_time)->format('h:i A') : 'Inside' }}
                                                    </span>
                                                @endforeach
                                            @else
                                                {{ $att->check_in_time ? \Carbon\Carbon::parse($att->check_in_time)->format('h:i A') : '—' }}
                                                @if ($att->check_out_time)
                                                    – {{ \Carbon\Carbon::parse($att->check_out_time)->format('h:i A') }}
                                                @endif
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="text-center py-3 text-muted small border rounded-3">
                                    No attendance marked in this date range.
                                </div>
                            @endforelse
                        </div>

                        {{-- DESKTOP & PRINT TABLE (Attendance) --}}
                        <div class="table-responsive border rounded-3 d-none d-md-block d-print-block">
                            <table class="table table-sm table-striped align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Date</th>
                                        <th>Status</th>
                                        <th>Sessions (In / Out)</th>
                                        <th class="text-end pe-3">Time Studied</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($attendances as $att)
                                        @php
                                            $dateKey = $att->attendance_date->toDateString();
                                            $dayLogs = isset($logsByDate)
                                                ? $logsByDate->get($dateKey, collect())
                                                : collect();
                                            $dayMins = (int) $dayLogs->sum('duration_minutes');
                                            $dayHours = intdiv($dayMins, 60);
                                            $dayRemMins = $dayMins % 60;
                                            $dayDurationLabel =
                                                $dayMins > 0
                                                    ? ($dayHours > 0
                                                        ? "{$dayHours}h {$dayRemMins}m"
                                                        : "{$dayRemMins}m")
                                                    : '—';
                                        @endphp
                                        <tr>
                                            <td class="ps-3 fw-semibold text-nowrap">
                                                {{ $att->attendance_date->format('d M Y') }}
                                                <div class="text-muted fw-normal" style="font-size: 0.72rem;">
                                                    {{ $att->attendance_date->format('l') }}
                                                </div>
                                            </td>
                                            <td>
                                                @if ($att->status === 'present')
                                                    <span class="badge bg-success-subtle text-success">Present</span>
                                                @else
                                                    <span class="badge bg-danger-subtle text-danger">Absent</span>
                                                @endif
                                            </td>
                                            <td class="text-muted text-nowrap" style="font-size: 0.78rem;">
                                                @if ($att->status === 'present')
                                                    @if ($dayLogs->isNotEmpty())
                                                        @foreach ($dayLogs as $idx => $lg)
                                                            <div>
                                                                <span
                                                                    class="fw-semibold text-dark">#{{ $idx + 1 }}:</span>
                                                                {{ \Carbon\Carbon::parse($lg->check_in_time)->format('h:i A') }}
                                                                –
                                                                {{ $lg->check_out_time ? \Carbon\Carbon::parse($lg->check_out_time)->format('h:i A') : 'Inside' }}
                                                            </div>
                                                        @endforeach
                                                    @else
                                                        {{ $att->check_in_time ? \Carbon\Carbon::parse($att->check_in_time)->format('h:i A') : '—' }}
                                                        @if ($att->check_out_time)
                                                            –
                                                            {{ \Carbon\Carbon::parse($att->check_out_time)->format('h:i A') }}
                                                        @endif
                                                    @endif
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td class="text-end pe-3 fw-bold text-primary text-nowrap">
                                                @if ($att->status === 'present')
                                                    {{ $dayDurationLabel }}
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-3 text-muted">
                                                No attendance marked in this date range.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Right: Fee Payment History --}}
                    <div class="col-12 col-lg-5">
                        <h6 class="fw-bold mb-2 small">
                            <i class="fa-solid fa-wallet text-success me-1"></i> Fee Payment History
                        </h6>

                        {{-- MOBILE CARDS (Payments) --}}
                        <div class="d-md-none d-print-none">
                            @forelse ($student->payments as $pay)
                                <div
                                    class="pr-mobile-card p-2 px-3 mb-2 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold small">
                                            {{ \Carbon\Carbon::parse($pay->payment_date)->format('d M Y') }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.7rem;">
                                            RCPT-{{ str_pad((string) $pay->id, 5, '0', STR_PAD_LEFT) }}
                                            &bull; <span
                                                class="text-uppercase">{{ str_replace('_', ' ', $pay->payment_method) }}</span>
                                        </div>
                                    </div>
                                    <div class="fw-bold text-success">
                                        ₹{{ number_format((float) $pay->amount, 0) }}
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-3 text-muted small border rounded-3">
                                    No payments recorded yet.
                                </div>
                            @endforelse
                        </div>

                        {{-- DESKTOP & PRINT TABLE (Payments) --}}
                        <div class="table-responsive border rounded-3 d-none d-md-block d-print-block">
                            <table class="table table-sm table-striped align-middle mb-0 small text-nowrap">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Date</th>
                                        <th>Receipt</th>
                                        <th>Mode</th>
                                        <th class="text-end pe-3">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($student->payments as $pay)
                                        <tr>
                                            <td class="ps-3">
                                                {{ \Carbon\Carbon::parse($pay->payment_date)->format('d M Y') }}</td>
                                            <td class="text-muted">
                                                RCPT-{{ str_pad((string) $pay->id, 5, '0', STR_PAD_LEFT) }}</td>
                                            <td class="text-uppercase">{{ str_replace('_', ' ', $pay->payment_method) }}
                                            </td>
                                            <td class="text-end pe-3 fw-bold text-success">
                                                ₹{{ number_format((float) $pay->amount, 0) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-3 text-muted">
                                                No payments recorded yet.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
@endsection
