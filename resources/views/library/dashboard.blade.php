@extends('layouts.library')

@section('title', 'LMSP — Library Dashboard')

@php
    $isAdvanced = (auth()->user()->library->dashboard_mode ?? 'simple') === 'advanced';
@endphp

@section('content')
    <style>
        /* Compact & Responsive Dashboard Overrides */
        .dash-compact .welcome {
            padding: 0.75rem 1rem !important;
            border-radius: 14px;
        }

        .dash-compact .kpi-card {
            padding: 0.85rem 0.95rem !important;
            border-radius: 14px !important;
            height: 100%;
        }

        .dash-compact .kpi-top {
            margin-bottom: 0.45rem !important;
            gap: 0.4rem;
        }

        .dash-compact .kpi-icon {
            width: 34px !important;
            height: 34px !important;
            font-size: 0.9rem !important;
            border-radius: 10px !important;
        }

        .dash-compact .trend {
            font-size: 0.68rem !important;
            padding: 0.15rem 0.5rem !important;
            white-space: nowrap;
        }

        .dash-compact .kpi-label {
            font-size: 0.75rem !important;
            margin-bottom: 0.1rem !important;
        }

        .dash-compact .kpi-value {
            font-size: 1.35rem !important;
            line-height: 1.2 !important;
            margin-bottom: 0.1rem !important;
        }

        .dash-compact .kpi-meta {
            font-size: 0.7rem !important;
        }

        .dash-compact .panel {
            padding: 0.95rem !important;
            border-radius: 14px !important;
        }

        .dash-compact .panel-head {
            margin-bottom: 0.7rem !important;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .dash-compact .panel-title {
            font-size: 0.95rem !important;
        }

        .dash-compact .panel-sub {
            font-size: 0.72rem !important;
        }

        .dash-compact .quick-grid {
            display: grid !important;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.55rem !important;
        }

        .dash-compact .quick {
            padding: 0.7rem 0.5rem !important;
            border-radius: 12px !important;
            text-align: center;
        }

        .dash-compact .quick-icon {
            width: 32px !important;
            height: 32px !important;
            font-size: 0.85rem !important;
            margin: 0 auto 0.35rem !important;
        }

        .dash-compact .quick-title {
            font-size: 0.78rem !important;
            line-height: 1.2;
        }

        .dash-compact .quick-sub {
            font-size: 0.65rem !important;
            display: none;
        }

        .dash-compact .seat-grid {
            grid-template-columns: repeat(auto-fill, minmax(46px, 1fr)) !important;
            gap: 0.35rem !important;
        }

        .dash-compact .seat {
            padding: 0.35rem 0.2rem !important;
            font-size: 0.7rem !important;
            border-radius: 8px !important;
        }

        .dash-compact .upgrade {
            padding: 1.25rem !important;
            border-radius: 14px !important;
        }

        .dash-compact .upgrade h3 {
            font-size: 1.15rem !important;
        }

        .dash-compact .upgrade p {
            font-size: 0.8rem !important;
            margin-bottom: 0.5rem !important;
        }

        @media (min-width: 768px) {
            .dash-compact .quick-sub {
                display: block;
            }

            .dash-compact .quick {
                text-align: left;
                padding: 0.75rem !important;
            }

            .dash-compact .quick-icon {
                margin: 0 0 0.4rem !important;
            }
        }

        @media (max-width: 575.98px) {
            .dash-compact .kpi-value {
                font-size: 1.15rem !important;
            }

            .dash-compact .date-pill {
                font-size: 0.72rem !important;
                padding: 0.25rem 0.6rem !important;
            }

            .dash-compact .bar-chart {
                height: 150px !important;
            }
        }
    </style>

    <div class="dash-compact">
        <!-- WELCOME SECTION (Compact) -->
        <section class="welcome mb-3">
            <div class="row align-items-center g-2">
                <div class="col-12 col-md-7">
                    <span class="welcome-kicker">
                        <i class="fa-solid fa-sparkles"></i>
                        {{ $library->library_name ?? 'Library Overview' }}
                        <span class="ms-1 d-inline-flex align-items-center gap-1 text-success" style="font-size:8px;">
                            <span class="rounded-circle bg-success d-inline-block" style="width:5px;height:5px;"></span>
                            LIVE
                        </span>
                    </span>
                    <h1 class="h4 fw-bold mb-0 mt-1">Namaste, {{ $user->name ?? 'Admin' }} 🙏</h1>
                    <p class="mb-0 small text-muted">Here’s what’s happening in your study library today.</p>
                </div>

                <div
                    class="col-12 col-md-5 d-flex flex-wrap justify-content-start justify-content-md-end align-items-center gap-2">
                    @if ($stats['pendingStudents'] > 0)
                        <a href="/library/students" class="btn btn-warning btn-sm fw-semibold rounded-pill px-3 py-1"
                            style="font-size: 0.75rem;">
                            <i class="fa-solid fa-hourglass-half me-1"></i> {{ $stats['pendingStudents'] }} Pending
                        </a>
                    @endif
                    <span class="date-pill">
                        <i class="fa-regular fa-calendar"></i>
                        {{ now()->format('D, d M Y') }}
                    </span>
                </div>
            </div>
        </section>

        <!-- SUBSCRIPTION DETAILS (Compact) -->
        @if ($isAdvanced)
            @if (isset($subscription) && $subscription)
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body py-2 px-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3 small">
                                <strong class="text-dark">{{ $subscription->plan->name ?? 'Current Plan' }}</strong>
                                <span class="text-muted">Start:
                                    <strong>{{ $subscription->start_date->format('d M Y') }}</strong></span>
                                <span class="text-muted">Expiry:
                                    <strong>{{ $subscription->end_date->format('d M Y') }}</strong></span>
                                @if (($subscription->plan->slug ?? '') === 'free-trial')
                                    <span class="text-primary">(Free Trial)</span>
                                @endif
                            </div>

                            <span class="badge bg-success rounded-pill px-3 py-1" style="font-size: 0.7rem;">
                                {{ ucfirst($subscription->status) }}
                            </span>
                        </div>
                    </div>
                </div>
            @else
                <div class="alert alert-warning rounded-3 py-2 px-3 mb-3 small">
                    Your subscription is not active. Please choose a plan to continue.
                </div>
            @endif
        @endif

        <!-- KPIS SECTION (Compact Grid) -->
        <section class="mb-3">
            <div class="row g-2 g-md-3">
                <div class="col-6 col-md-4 {{ $isAdvanced ? 'col-xl-2' : '' }}">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon"><i class="fa-solid fa-users"></i></div>
                            <span class="trend up">{{ $stats['activeStudents'] }} active</span>
                        </div>
                        <div class="kpi-label">Total Students</div>
                        <div class="kpi-value">{{ $stats['totalStudents'] }}</div>
                        <div class="kpi-meta">{{ $stats['newThisMonth'] }} new this mo.</div>
                    </div>
                </div>

                <div class="col-6 col-md-4 {{ $isAdvanced ? 'col-xl-2' : '' }}">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon green"><i class="fa-solid fa-user-check"></i></div>
                            <span class="trend up">{{ $stats['insideNow'] }} in</span>
                        </div>
                        <div class="kpi-label">Present Today</div>
                        <div class="kpi-value">{{ $stats['presentToday'] }}</div>
                        <div class="kpi-meta">{{ $stats['attendanceRatePercent'] }}% rate</div>
                    </div>
                </div>

                <div class="col-6 col-md-4 {{ $isAdvanced ? 'col-xl-2' : '' }}">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon orange"><i class="fa-solid fa-wallet"></i></div>
                            <span class="trend down">Due</span>
                        </div>
                        <div class="kpi-label">Pending Fees</div>
                        <div class="kpi-value">₹{{ number_format($stats['totalPendingDues'], 0) }}</div>
                        <div class="kpi-meta">Total pending</div>
                    </div>
                </div>

                @if ($isAdvanced)
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="kpi-card">
                            <div class="kpi-top">
                                <div class="kpi-icon purple"><i class="fa-solid fa-chair"></i></div>
                                <span class="trend up">{{ $stats['seatOccupancyPercent'] }}%</span>
                            </div>
                            <div class="kpi-label">Seat Usage</div>
                            <div class="kpi-value">
                                {{ $stats['occupiedSeats'] + $stats['partialSeats'] }}/{{ $stats['totalSeats'] }}</div>
                            <div class="kpi-meta">{{ $stats['availableSeats'] }} free &bull; {{ $stats['partialSeats'] }}
                                part.</div>
                        </div>
                    </div>

                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="kpi-card">
                            <div class="kpi-top">
                                <div class="kpi-icon orange"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                                <span class="trend up">{{ now()->format('M') }}</span>
                            </div>
                            <div class="kpi-label">Month Revenue</div>
                            <div class="kpi-value">₹{{ number_format($stats['thisMonthRevenue'], 0) }}</div>
                            <div class="kpi-meta">Collected</div>
                        </div>
                    </div>

                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="kpi-card">
                            <div class="kpi-top">
                                <div class="kpi-icon pink"><i class="fa-solid fa-clock"></i></div>
                                <span class="trend {{ $stats['expiringSoonCount'] > 0 ? 'down' : 'up' }}">7d</span>
                            </div>
                            <div class="kpi-label">Expiring Soon</div>
                            <div class="kpi-value">{{ $stats['expiringSoonCount'] }}</div>
                            <div class="kpi-meta">Next 7 days</div>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <!-- UPCOMING DUES + QUICK ACTIONS -->
        <section class="mb-3">
            <div class="row g-2 g-md-3">
                <div class="col-12 col-lg-7 col-xl-8 order-2 order-lg-1">
                    <div class="panel h-100">
                        <div class="panel-head">
                            <div>
                                <div class="panel-title">Upcoming Dues</div>
                                <div class="panel-sub">Fees due in the next 7 days</div>
                            </div>
                            <a href="/library/fees" class="panel-action small">Fees & Payments</a>
                        </div>

                        <div class="px-1">
                            @forelse ($upcomingDues as $due)
                                <div
                                    class="d-flex justify-content-between align-items-center gap-2 py-2 border-bottom small">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-truncate">{{ $due->name }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            Due {{ $due->computed_next_due->format('d M Y') }}
                                        </div>
                                    </div>
                                    <span class="fw-bold text-nowrap text-danger">
                                        ₹{{ number_format((float) $due->payable_fee, 0) }}
                                    </span>
                                </div>
                            @empty
                                <div class="small text-muted py-2">No dues are expected in the next 7 days.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5 col-xl-4 order-1 order-lg-2">
                    <div class="panel h-100">
                        <div class="panel-head">
                            <div>
                                <div class="panel-title">Quick Actions</div>
                                <div class="panel-sub">Common library operations</div>
                            </div>
                        </div>

                        <div class="quick-grid">
                            <a href="/library/students/add" class="quick text-decoration-none">
                                <div class="quick-icon"><i class="fa-solid fa-user-plus"></i></div>
                                <div class="quick-title">New Student</div>
                                <div class="quick-sub">Add profile</div>
                            </a>

                            <a href="/library/fees" class="quick text-decoration-none">
                                <div class="quick-icon"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                                <div class="quick-title">Collect Fee</div>
                                <div class="quick-sub">Add payment</div>
                            </a>

                            <a href="/library/attendance/kiosk" class="quick text-decoration-none">
                                <div class="quick-icon"><i class="fa-solid fa-tablet-screen-button"></i></div>
                                <div class="quick-title">Open Kiosk</div>
                                <div class="quick-sub">Attendance</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if ($isAdvanced)
            <!-- SHIFT-WISE OVERVIEW STRIP -->
            @if ($shiftSummary->isNotEmpty())
                <section class="mb-3">
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <div class="panel-title">Active Shifts Breakdown</div>
                                <div class="panel-sub">Enrolled students and live presence per shift</div>
                            </div>
                            <a href="/library/shifts" class="panel-action small">Manage Shifts</a>
                        </div>
                        <div class="row g-2">
                            @foreach ($shiftSummary as $sh)
                                <div class="col-6 col-md-4 col-lg-3">
                                    <div class="border rounded-3 p-2 bg-light h-100">
                                        <div class="d-flex justify-content-between align-items-center gap-1">
                                            <span class="fw-bold small text-dark text-truncate">{{ $sh->name }}</span>
                                            <span class="badge bg-primary-subtle text-primary"
                                                style="font-size: 0.65rem;">
                                                {{ $sh->duration }}h
                                            </span>
                                        </div>
                                        <div class="text-muted text-truncate" style="font-size: 0.7rem;">
                                            {{ $sh->timing }}</div>
                                        <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top"
                                            style="font-size: 0.72rem;">
                                            <span><strong>{{ $sh->enrolled }}</strong> Enrolled</span>
                                            <span class="text-success fw-semibold">{{ $sh->inside }} In</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            <!-- CHART + SEAT MAP -->
            <section class="mb-3">
                <div class="row g-2 g-md-3">
                    <div class="col-12 col-xl-8 visual-chart">
                        <div class="panel h-100">
                            <div class="panel-head">
                                <div>
                                    <div class="panel-title">Attendance Overview</div>
                                    <div class="panel-sub">Daily attendance for the last 7 days</div>
                                </div>
                                <a href="/library/attendance" class="panel-action small">Open Register <i
                                        class="fa-solid fa-arrow-right ms-1"></i></a>
                            </div>

                            <div class="chart-wrap">
                                <div class="chart-summary">
                                    <div>
                                        <div class="chart-value fs-4">{{ $stats['weeklyCheckInsTotal'] }}</div>
                                        <div class="chart-note">Total check-ins (Last 7 days)</div>
                                    </div>
                                    <span class="badge rounded-pill text-bg-light">Last 7 Days</span>
                                </div>

                                <div class="bar-chart">
                                    @foreach ($weeklyAttendance as $idx => $dayItem)
                                        <div class="bar-col"
                                            title="{{ $dayItem->label }}: {{ $dayItem->check_in }} In, {{ $dayItem->check_out }} Out">
                                            <div class="bar"
                                                style="height:{{ $dayItem->in_height }}%;animation-delay:{{ $idx * 0.05 }}s">
                                            </div>
                                            <div class="bar secondary"
                                                style="height:{{ $dayItem->out_height }}%;animation-delay:{{ $idx * 0.05 + 0.03 }}s">
                                            </div>
                                            <span class="bar-label">{{ $dayItem->label }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="chart-legend">
                                    <span><span class="legend-dot legend-blue"></span>Check-in</span>
                                    <span><span class="legend-dot legend-purple"></span>Check-out</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-xl-4 visual-seat">
                        <div class="panel h-100">
                            <div class="panel-head">
                                <div>
                                    <div class="panel-title">Live Seat Occupancy</div>
                                    <div class="panel-sub">First {{ $seats->count() }} seats (shift-wise)</div>
                                </div>
                                <a href="/library/seats" class="panel-action small">Manage</a>
                            </div>

                            <div class="seat-map">
                                <div class="seat-summary mb-2">
                                    <div class="seat-stat">
                                        <small>Full</small>
                                        <strong>{{ $stats['occupiedSeats'] }}</strong>
                                    </div>
                                    <div class="seat-stat">
                                        <small>Partial</small>
                                        <strong>{{ $stats['partialSeats'] }}</strong>
                                    </div>
                                    <div class="seat-stat">
                                        <small>Empty</small>
                                        <strong>{{ $stats['availableSeats'] }}</strong>
                                    </div>
                                </div>

                                <div class="seat-grid">
                                    @forelse ($seats as $seat)
                                        @php
                                            $shortLabel = preg_replace('/^LIB\d+-/', '', $seat->seat_number);
                                            $seatClass = match ($seat->computed_status) {
                                                'maintenance' => 'reserved',
                                                'occupied' => 'occupied',
                                                'partial' => 'occupied',
                                                default => 'available',
                                            };
                                            $seatStyle =
                                                $seat->computed_status === 'partial'
                                                    ? 'background:#e0f2fe;color:#0369a1;border-color:#7dd3fc;'
                                                    : '';
                                            $occupants = $seat->activeStudents
                                                ->map(fn($s) => $s->name . ' (' . ($s->shift->shift_name ?? '') . ')')
                                                ->implode(', ');
                                            $seatTitle =
                                                $seat->seat_number .
                                                ' — ' .
                                                ($occupants ?: ucfirst($seat->computed_status));
                                        @endphp
                                        <div class="seat {{ $seatClass }}" style="{{ $seatStyle }}"
                                            title="{{ $seatTitle }}">
                                            @if ($seat->computed_status === 'occupied')
                                                <i class="fa-solid fa-user"></i>
                                            @elseif ($seat->computed_status === 'partial')
                                                <i class="fa-solid fa-clock"></i>
                                            @elseif ($seat->computed_status === 'maintenance')
                                                <i class="fa-solid fa-wrench"></i>
                                            @else
                                                <i class="fa-solid fa-check"></i>
                                            @endif
                                            {{ $shortLabel }}
                                        </div>
                                    @empty
                                        <div class="text-muted small py-3 text-center" style="grid-column: 1 / -1;">
                                            No seats generated yet. <a href="/library/seats">Setup Seats</a>
                                        </div>
                                    @endforelse
                                </div>

                                <div class="seat-legend mt-2">
                                    <span><span class="legend-dot" style="background:#2fcf96"></span>Empty</span>
                                    <span><span class="legend-dot" style="background:#7dd3fc"></span>Partial</span>
                                    <span><span class="legend-dot" style="background:#27abff"></span>Full</span>
                                    <span><span class="legend-dot" style="background:#967aff"></span>Maint.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- RECENT STUDENTS + ACTIVITY -->
            <section class="mb-3">
                <div class="row g-2 g-md-3">
                    <div class="col-12 col-xl-8">
                        <div class="panel h-100">
                            <div class="panel-head">
                                <div>
                                    <div class="panel-title">Recent Students</div>
                                    <div class="panel-sub">Latest admissions, shifts, and fee status</div>
                                </div>
                                <a href="/library/students" class="panel-action small">View All</a>
                            </div>

                            <div class="table-responsive">
                                <table class="table student-table align-middle mb-0 small text-nowrap">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Shift</th>
                                            <th>Seat</th>
                                            <th>Monthly</th>
                                            <th>Status</th>
                                            <th>Joined</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($recentStudents as $st)
                                            @php
                                                $initials = collect(explode(' ', trim($st->name)))
                                                    ->filter()
                                                    ->take(2)
                                                    ->map(fn($part) => strtoupper(substr($part, 0, 1)))
                                                    ->implode('');
                                            @endphp
                                            <tr>
                                                <td>
                                                    <a href="/library/students/view/{{ $st->id }}"
                                                        class="text-decoration-none text-dark">
                                                        <div class="student">
                                                            @if ($st->photo)
                                                                <img src="{{ route('students.photo', $st->id) }}"
                                                                    alt="{{ $st->name }}"
                                                                    class="rounded-circle object-fit-cover border flex-shrink-0"
                                                                    style="width: 30px; height: 30px;">
                                                            @else
                                                                <div class="student-avatar"
                                                                    style="width: 30px; height: 30px; font-size: 0.7rem;">
                                                                    {{ $initials ?: 'ST' }}
                                                                </div>
                                                            @endif
                                                            <div>
                                                                <div class="student-name small fw-semibold">
                                                                    {{ $st->name }}</div>
                                                                <div class="student-id" style="font-size: 0.68rem;">
                                                                    {{ $st->student_code }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </a>
                                                </td>
                                                <td>
                                                    @if ($st->shift)
                                                        <span
                                                            class="badge bg-info-subtle text-info-emphasis border border-info-subtle"
                                                            style="font-size: 0.68rem;">
                                                            {{ $st->shift->shift_name }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td>{{ $st->seat ? $st->seat->seat_number : '—' }}</td>
                                                <td>
                                                    {{ $st->status === 'pending' ? '—' : '₹' . number_format((float) $st->payable_fee, 0) }}
                                                </td>
                                                <td>
                                                    @if ($st->status === 'pending')
                                                        <span class="status pending" style="font-size: 0.68rem;">
                                                            <i class="fa-solid fa-circle"></i>Pending
                                                        </span>
                                                    @elseif ($st->computed_balance > 0)
                                                        <span class="status pending" style="font-size: 0.68rem;">
                                                            <i class="fa-solid fa-circle"></i>Due
                                                            ₹{{ number_format($st->computed_balance, 0) }}
                                                        </span>
                                                    @else
                                                        <span class="status present" style="font-size: 0.68rem;">
                                                            <i class="fa-solid fa-circle"></i>Clear
                                                        </span>
                                                    @endif
                                                </td>
                                                <td>{{ $st->admission_date ? $st->admission_date->format('d M') : '—' }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-3 text-muted">
                                                    No students admitted yet. <a href="/library/students/add">Add first
                                                        student</a>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-xl-4">
                        <div class="panel h-100">
                            <div class="panel-head">
                                <div>
                                    <div class="panel-title">Recent Activity</div>
                                    <div class="panel-sub">Latest updates from your library</div>
                                </div>
                                <a href="/library/fees" class="panel-action small">All</a>
                            </div>

                            <div class="activity-list">
                                @forelse ($recentActivities as $act)
                                    <div class="activity py-2">
                                        @if ($act->type === 'payment')
                                            <div class="activity-icon"
                                                style="width: 30px; height: 30px; font-size: 0.75rem;">
                                                <i class="fa-solid fa-money-bill-wave"></i>
                                            </div>
                                        @else
                                            <div class="activity-icon green"
                                                style="width: 30px; height: 30px; font-size: 0.75rem;">
                                                <i class="fa-solid fa-user-plus"></i>
                                            </div>
                                        @endif
                                        <div class="activity-text small">
                                            <strong>{{ $act->title }}</strong> {{ $act->detail }}
                                            <span class="activity-time" style="font-size: 0.68rem;">
                                                {{ $act->timestamp->diffForHumans() }}
                                            </span>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-muted small py-3 text-center">
                                        No recent activity recorded yet.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- PERFORMANCE + UPGRADE -->
            <section class="mb-3">
                <div class="row g-2 g-md-3">
                    <div class="col-12 col-lg-6">
                        <div class="panel h-100">
                            <div class="panel-head">
                                <div>
                                    <div class="panel-title">Library Performance</div>
                                    <div class="panel-sub">Current plan utilization</div>
                                </div>
                            </div>

                            @php
                                $maxPlanSeats = $subscription?->plan?->max_seats ?? max(1, $stats['totalSeats']);
                                $studentCapacityPercent =
                                    $maxPlanSeats > 0
                                        ? min(100, (int) round(($stats['activeStudents'] / $maxPlanSeats) * 100))
                                        : 0;
                            @endphp

                            <div class="mini-progress">
                                <div class="progress-row">
                                    <div class="progress-head small">
                                        <span>Student Capacity</span>
                                        <span>{{ $studentCapacityPercent }}%</span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar" style="width:{{ $studentCapacityPercent }}%"></div>
                                    </div>
                                </div>

                                <div class="progress-row">
                                    <div class="progress-head small">
                                        <span>Shift-Hour Utilization</span>
                                        <span>{{ $stats['seatOccupancyPercent'] }}%</span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar purple"
                                            style="width:{{ $stats['seatOccupancyPercent'] }}%"></div>
                                    </div>
                                </div>

                                <div class="progress-row">
                                    <div class="progress-head small">
                                        <span>Monthly Collection</span>
                                        <span>{{ $stats['collectionRatePercent'] }}%</span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar green"
                                            style="width:{{ $stats['collectionRatePercent'] }}%"></div>
                                    </div>
                                </div>

                                <div class="progress-row mb-0">
                                    <div class="progress-head small">
                                        <span>Today's Attendance</span>
                                        <span>{{ $stats['attendanceRatePercent'] }}%</span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar" style="width:{{ $stats['attendanceRatePercent'] }}%">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <div class="upgrade h-100">
                            <span class="upgrade-badge"><i class="fa-solid fa-crown me-1"></i> GROW WITH LMSP</span>
                            <h3 class="mt-2">Run your study library like a modern business.</h3>
                            <p>
                                Unlock advanced analytics, automated reminders, additional staff accounts
                                and higher student capacity with your next LMSP plan.
                            </p>
                            <a href="/billing/upgrade" class="btn btn-light btn-sm fw-semibold mt-1">
                                View Plans <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection
