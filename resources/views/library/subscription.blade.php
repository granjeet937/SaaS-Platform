@extends('layouts.library')

@section('title', 'Subscription & Plan — ' . ($library->library_name ?? 'LMSP'))

@section('content')
    @php
        $pendingSub = $history->firstWhere('payment_status', 'pending');
        $upiId = '8850821988@ptyes';
    @endphp

    <style>
        .sub-hero-active {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #2563eb 100%);
        }

        .sub-hero-expired {
            background: linear-gradient(135deg, #450a0a 0%, #991b1b 55%, #dc2626 100%);
        }

        .plan-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .plan-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.09) !important;
        }

        .plan-card-popular {
            border: 2px solid #2563eb !important;
            background: linear-gradient(180deg, #eff6ff 0%, #ffffff 35%);
        }

        @media (max-width: 575.98px) {
            .sub-hero-body {
                padding: 1.25rem !important;
            }

            .plan-card-body {
                padding: 1.25rem !important;
            }
        }
    </style>

    <div class="container-fluid py-2 py-md-3 px-2 px-md-3">
        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 mb-md-4">
            <div>
                <h4 class="fw-bold mb-0 fs-5 fs-md-4">Subscription & Billing</h4>
                <small class="text-muted">Manage your LMSP plan, validity & payment history</small>
            </div>
            <a href="{{ route('library.support') }}" class="btn btn-outline-secondary btn-sm rounded-3">
                <i class="fa-solid fa-headset me-1"></i> Billing Help
            </a>
        </div>

        {{-- Pending Verification Alert (if renewal already submitted) --}}
        @if ($pendingSub)
            <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex align-items-start gap-3 mb-3 mb-md-4 p-3">
                <div class="bg-warning bg-opacity-25 text-warning-emphasis rounded-3 p-2 flex-shrink-0">
                    <i class="fa-solid fa-hourglass-half fs-5"></i>
                </div>
                <div class="small">
                    <div class="fw-bold text-dark">Renewal Verification In Progress</div>
                    <div class="text-muted">
                        Your request for <strong>{{ $pendingSub->plan?->name }}</strong>
                        (Ref: <code>{{ $pendingSub->transaction_id }}</code>) is under review and will be activated shortly.
                    </div>
                </div>
            </div>
        @endif

        {{-- Current Active Plan Status Card --}}
        <div
            class="card border-0 shadow-sm rounded-4 mb-4 text-white {{ $activeSub ? 'sub-hero-active' : 'sub-hero-expired' }}">
            <div class="card-body sub-hero-body p-4">
                @if ($activeSub)
                    @php
                        $daysLeft = max(0, (int) today()->diffInDays($activeSub->end_date, false));
                        $totalDays = max(1, (int) $activeSub->start_date->diffInDays($activeSub->end_date));
                        $percentLeft = min(100, max(5, (int) round(($daysLeft / $totalDays) * 100)));
                    @endphp
                    <div
                        class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                        <div class="flex-grow-1 w-100">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-success text-white fw-semibold px-2.5 py-1 rounded-pill">
                                    <i class="fa-solid fa-circle-check me-1"></i> ACTIVE PLAN
                                </span>
                                @if ($daysLeft <= 3)
                                    <span class="badge bg-warning text-dark fw-semibold rounded-pill">Expiring Soon</span>
                                @endif
                            </div>
                            <h3 class="fw-bold mb-1 fs-4 fs-md-3">{{ $activeSub->plan?->name ?? 'Standard Plan' }}</h3>
                            <p class="mb-3 opacity-75 small">
                                <i class="fa-regular fa-calendar me-1"></i>
                                <strong>{{ $activeSub->start_date->format('d M Y') }}</strong> &rarr;
                                <strong>{{ $activeSub->end_date->format('d M Y') }}</strong>
                            </p>

                            {{-- Validity Progress Bar --}}
                            <div class="bg-white bg-opacity-10 rounded-pill p-1" style="max-width: 420px;">
                                <div class="progress bg-transparent" style="height: 6px;">
                                    <div class="progress-bar {{ $daysLeft <= 3 ? 'bg-warning' : 'bg-info' }} rounded-pill"
                                        style="width: {{ $percentLeft }}%"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Days Remaining Pill (Mobile Friendly Box) --}}
                        <div
                            class="bg-white bg-opacity-10 border border-white border-opacity-25 rounded-4 px-4 py-3 text-center align-self-stretch align-self-md-center flex-shrink-0">
                            <div class="fs-1 fw-bold lh-1">{{ $daysLeft }}</div>
                            <div class="small text-uppercase opacity-75 mt-1"
                                style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                Days Left
                            </div>
                        </div>
                    </div>
                @else
                    <div
                        class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                        <div>
                            <span class="badge bg-white text-danger fw-bold mb-2 rounded-pill px-3">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> EXPIRED / INACTIVE
                            </span>
                            <h4 class="fw-bold mb-1">No Active Subscription</h4>
                            <p class="mb-0 small opacity-75">
                                Choose a plan below and submit your payment reference to unlock full library features.
                            </p>
                        </div>
                        <a href="#plansSection" class="btn btn-light text-danger fw-bold rounded-3 px-4 flex-shrink-0">
                            Renew Now <i class="fa-solid fa-arrow-down ms-1"></i>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- Available Plans Grid --}}
        <div id="plansSection" class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">Choose / Renew a Plan</h6>
            <span class="text-muted small"><i class="fa-solid fa-bolt text-warning me-1"></i>Instant Activation</span>
        </div>

        <div class="row g-3 g-md-4 mb-4">
            @foreach ($plans as $plan)
                <div class="col-12 col-sm-6 col-xl-3">
                    <div
                        class="card border-0 shadow-sm rounded-4 h-100 plan-card {{ $plan->is_popular ? 'plan-card-popular' : '' }}">
                        <div class="card-body plan-card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h5 class="fw-bold mb-0">{{ $plan->name }}</h5>
                                @if ($plan->is_popular)
                                    <span class="badge bg-primary rounded-pill px-2.5">POPULAR</span>
                                @endif
                            </div>

                            <div class="my-2">
                                <span class="fs-2 fw-bold text-primary">₹{{ number_format($plan->price, 0) }}</span>
                                <span class="small text-muted">/ {{ $plan->duration_label }}</span>
                            </div>

                            <hr class="my-2 opacity-10">

                            <ul class="list-unstyled small text-muted mb-4 d-flex flex-column gap-2 mt-2">
                                @foreach ($plan->features ?? [] as $feat)
                                    <li class="d-flex align-items-start gap-2">
                                        <i class="fa-solid fa-circle-check text-success mt-1 flex-shrink-0"></i>
                                        <span>{{ $feat }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            @php
                                $isFreeTrial =
                                    (float) $plan->price <= 0 || str_contains(strtolower($plan->name), 'trial');
                                $isCurrentActivePlan = $activeSub && (int) $activeSub->plan_id === (int) $plan->id;
                            @endphp
                            @if ($isFreeTrial)
                                <button type="button"
                                    class="btn btn-light text-muted border w-100 mt-auto py-2 rounded-3 fw-semibold"
                                    disabled>
                                    @if ($isCurrentActivePlan)
                                        <i class="fa-solid fa-circle-check text-success me-1"></i> Active Free Trial
                                    @else
                                        <i class="fa-solid fa-gift me-1"></i> Free Trial (One-Time)
                                    @endif
                                </button>
                            @else
                                <button type="button"
                                    class="btn {{ $plan->is_popular ? 'btn-primary' : 'btn-outline-primary' }} w-100 mt-auto py-2 rounded-3 fw-semibold"
                                    data-bs-toggle="modal" data-bs-target="#renewModal{{ $plan->id }}"
                                    @disabled((bool) $pendingSub)>
                                    @if ($pendingSub)
                                        Verification Pending
                                    @elseif ($isCurrentActivePlan)
                                        Extend / Renew Plan
                                    @else
                                        Select & Upgrade
                                    @endif
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Mobile-Friendly Renewal Payment Modal --}}
                <div class="modal fade" id="renewModal{{ $plan->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
                        <form method="POST" action="{{ route('library.subscription.renew') }}"
                            class="modal-content rounded-4 border-0 shadow">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <div class="modal-header border-bottom">
                                <div>
                                    <h6 class="modal-title fw-bold mb-0">Activate {{ $plan->name }}</h6>
                                    <small class="text-muted">{{ $plan->duration_label }} validity</small>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>

                            <div class="modal-body p-3 p-md-4">
                                {{-- Amount Summary Box --}}
                                <div
                                    class="bg-primary bg-opacity-10 border border-primary border-opacity-25 rounded-4 p-3 text-center mb-3">
                                    <div class="small text-muted">Amount Payable</div>
                                    <div class="fs-2 fw-bold text-primary">₹{{ number_format($plan->price, 0) }}</div>
                                </div>

                                {{-- Copyable UPI Box + Mobile UPI App Button --}}
                                {{-- Dynamic UPI QR Code + Copyable UPI Box --}}
                                <div class="bg-light border rounded-4 p-3 mb-3 text-center">
                                    @php
                                        $upiUri =
                                            'upi://pay?pa=' .
                                            urlencode($upiId) .
                                            '&pn=' .
                                            urlencode('LMSP SaaS') .
                                            '&am=' .
                                            (int) $plan->price .
                                            '&cu=INR' .
                                            '&tn=' .
                                            urlencode(($library->library_code ?? 'LMSP') . ' ' . $plan->name);
                                    @endphp

                                    <div class="text-muted fw-semibold mb-2"
                                        style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                        SCAN QR WITH ANY UPI APP (GPAY / PHONEPE / PAYTM)
                                    </div>

                                    <div class="bg-white d-inline-block p-2 rounded-3 border shadow-sm mb-2">
                                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&margin=6&data={{ urlencode($upiUri) }}"
                                            alt="UPI QR Code" width="170" height="170" loading="lazy">
                                    </div>

                                    <div
                                        class="d-flex justify-content-between align-items-center bg-white border rounded-3 px-3 py-2 mt-2 text-start">
                                        <div>
                                            <div class="text-muted" style="font-size: 0.68rem;">UPI ID</div>
                                            <div class="fw-bold font-monospace small text-dark">{{ $upiId }}</div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-dark rounded-3 copy-upi-btn"
                                            data-upi="{{ $upiId }}">
                                            <i class="fa-regular fa-copy me-1"></i> Copy
                                        </button>
                                    </div>

                                    {{-- Direct UPI App Deep Link for Mobile Users --}}
                                    <a href="{{ $upiUri }}"
                                        class="btn btn-success btn-sm w-100 rounded-3 fw-semibold d-md-none mt-2">
                                        <i class="fa-solid fa-mobile-screen-button me-1"></i> Pay
                                        ₹{{ number_format($plan->price, 0) }} via UPI App
                                    </a>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">
                                        UPI / Bank Reference / 12-Digit UTR Number <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="transaction_id"
                                        class="form-control form-control-lg rounded-3 fs-6"
                                        placeholder="e.g., 432910482910" inputmode="text" required>
                                    <div class="form-text small">Enter the transaction reference shown in your UPI app
                                        after payment.</div>
                                </div>
                            </div>

                            <div class="modal-footer border-top">
                                <button type="button" class="btn btn-light rounded-3"
                                    data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary fw-semibold rounded-3 px-4">
                                    <i class="fa-solid fa-check-circle me-1"></i> Submit for Activation
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Billing & Subscription History --}}
        <div class="card border-0 shadow-sm rounded-4">
            <div
                class="card-header bg-white py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Billing & Subscription History</h6>
                <span class="badge bg-light text-dark border">{{ $history->total() }} Records</span>
            </div>

            {{-- Desktop Table View --}}
            <div class="card-body p-0 d-none d-md-block">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th class="ps-4">Plan</th>
                                <th>Validity Period</th>
                                <th>Amount</th>
                                <th>Reference ID</th>
                                <th>Payment</th>
                                <th class="pe-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($history as $item)
                                <tr>
                                    <td class="ps-4 fw-bold">{{ $item->plan?->name ?? 'Plan' }}</td>
                                    <td class="small">{{ $item->start_date?->format('d M Y') }} &rarr;
                                        {{ $item->end_date?->format('d M Y') }}</td>
                                    <td class="fw-semibold">₹{{ number_format($item->plan?->price ?? 0, 0) }}</td>
                                    <td class="small font-monospace text-muted">{{ $item->transaction_id ?? '—' }}</td>
                                    <td>
                                        <span
                                            class="badge {{ $item->payment_status === 'paid' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} text-capitalize">
                                            {{ $item->payment_status }}
                                        </span>
                                    </td>
                                    <td class="pe-4">
                                        <span
                                            class="badge {{ $item->status === 'active' ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' }} text-capitalize">
                                            {{ $item->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No subscription records found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Stacked Cards View (No Horizontal Scroll) --}}
            <div class="card-body p-3 d-md-none">
                @forelse ($history as $item)
                    <div class="border rounded-4 p-3 mb-2 bg-light bg-opacity-50">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div class="fw-bold text-dark">{{ $item->plan?->name ?? 'Plan' }}</div>
                            <div class="fw-bold text-primary">₹{{ number_format($item->plan?->price ?? 0, 0) }}</div>
                        </div>
                        <div class="small text-muted mb-2">
                            <i class="fa-regular fa-calendar me-1"></i>
                            {{ $item->start_date?->format('d M Y') }} &rarr; {{ $item->end_date?->format('d M Y') }}
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                            <span class="small font-monospace text-muted">Ref: {{ $item->transaction_id ?? '—' }}</span>
                            <div class="d-flex gap-1">
                                <span
                                    class="badge {{ $item->payment_status === 'paid' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} text-capitalize">
                                    {{ $item->payment_status }}
                                </span>
                                <span
                                    class="badge {{ $item->status === 'active' ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' }} text-capitalize">
                                    {{ $item->status }}
                                </span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-muted small">No subscription records found.</div>
                @endforelse
            </div>

            @if ($history->hasPages())
                <div class="card-footer bg-white border-top py-2 px-3">
                    {{ $history->links() }}
                </div>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.copy-upi-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const upi = this.dataset.upi;
                    navigator.clipboard.writeText(upi).then(() => {
                        const original = this.innerHTML;
                        this.innerHTML =
                            '<i class="fa-solid fa-check text-success me-1"></i> Copied';
                        setTimeout(() => {
                            this.innerHTML = original;
                        }, 1800);
                    });
                });
            });
        });
    </script>
@endsection
