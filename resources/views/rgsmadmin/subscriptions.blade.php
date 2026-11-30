@extends('layouts.rgsmadmin')

@section('title', 'Library Subscriptions — LMSP')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h5 class="fw-bold mb-0">Library Subscriptions</h5>
            <small class="text-muted">Track plan validity, assign/renew plans, and verify payments</small>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <div class="btn-group btn-group-sm">
                @foreach (['all' => 'All', 'active' => 'Active', 'pending' => 'Pending', 'expired' => 'Expired', 'unpaid' => 'Unpaid'] as $k => $lbl)
                    <a href="{{ url('/rgsmadmin/subscriptions?status=' . $k) }}"
                        class="btn {{ $status === $k ? 'btn-primary' : 'btn-outline-primary' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>

            <button class="btn btn-primary btn-sm rounded-3 px-3" data-bs-toggle="modal" data-bs-target="#assignSubModal">
                <i class="fa-solid fa-plus me-1"></i> Assign / Renew Plan
            </button>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th class="ps-4">Library</th>
                            <th>Plan</th>
                            <th>Period</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($subscriptions as $sub)
                            @php
                                $isExpired = $sub->end_date && \Carbon\Carbon::parse($sub->end_date)->lt(today());
                                $isFreeTrial =
                                    $sub->payment_status === 'not_required' || (float) ($sub->plan?->price ?? 0) <= 0;
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold">{{ $sub->library?->library_name ?? 'Deleted Library' }}</div>
                                    <small class="text-muted">{{ $sub->library?->library_code }}</small>
                                </td>
                                <td>
                                    <span
                                        class="badge bg-primary-subtle text-primary">{{ $sub->plan?->name ?? 'N/A' }}</span>
                                </td>
                                <td class="small">
                                    {{ \Carbon\Carbon::parse($sub->start_date)->format('d M Y') }} &rarr;
                                    <strong>{{ \Carbon\Carbon::parse($sub->end_date)->format('d M Y') }}</strong>
                                </td>
                                <td class="fw-semibold">₹{{ number_format($sub->plan?->price ?? 0, 0) }}</td>
                                <td>
                                    @if ($sub->payment_status === 'paid')
                                        <span class="badge bg-success-subtle text-success">Paid</span>
                                    @elseif ($sub->payment_status === 'not_required')
                                        <span class="badge bg-secondary-subtle text-secondary">Free Trial</span>
                                    @else
                                        <span
                                            class="badge bg-warning-subtle text-warning text-capitalize">{{ $sub->payment_status }}</span>
                                    @endif

                                    @if ($sub->transaction_id)
                                        <div class="text-muted font-monospace" style="font-size: 11px;">
                                            {{ $sub->transaction_id }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($isExpired || $sub->status === 'expired')
                                        <span class="badge bg-danger-subtle text-danger">Expired</span>
                                    @elseif ($sub->status === 'pending')
                                        <span class="badge bg-warning-subtle text-warning">Pending Approval</span>
                                    @elseif ($sub->status === 'active')
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    @else
                                        <span
                                            class="badge bg-secondary-subtle text-secondary text-capitalize">{{ $sub->status }}</span>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    @if (!$isFreeTrial && $sub->payment_status === 'pending')
                                        <form method="POST" action="{{ route('rgsmadmin.subscriptions.paid', $sub->id) }}"
                                            class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fa-solid fa-check me-1"></i> Mark Paid
                                            </button>
                                        </form>
                                    @elseif ($isExpired || $sub->status === 'expired')
                                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#assignSubModal"
                                            onclick="document.querySelector('#assignSubModal select[name=library_id]').value='{{ $sub->library_id }}'">
                                            <i class="fa-solid fa-rotate-right me-1"></i> Renew
                                        </button>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No subscriptions found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($subscriptions->hasPages())
            <div class="card-footer bg-white py-2 px-4">
                {{ $subscriptions->withQueryString()->links() }}
            </div>
        @endif
    </div>{{-- Assign / Renew Subscription Modal --}}
    <div class="modal fade" id="assignSubModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('rgsmadmin.subscriptions.assign') }}" class="modal-content rounded-4">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Assign or Renew Library Plan</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select Library</label>
                        <select name="library_id" class="form-select" required>
                            <option value="">-- Choose Library --</option>
                            @foreach ($libraries as $lib)
                                <option value="{{ $lib->id }}">{{ $lib->library_name }} ({{ $lib->library_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select Plan</label>
                        <select name="plan_id" class="form-select" required>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}">
                                    {{ $plan->name }} — ₹{{ number_format($plan->price, 0) }}
                                    ({{ $plan->duration_days }} days)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Start Date</label>
                            <input type="date" name="start_date" class="form-control" value="{{ date('Y-m-d') }}"
                                required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Payment Status</label>
                            <select name="payment_status" class="form-select" required>
                                <option value="paid">Paid</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Transaction / Reference ID (Optional)</label>
                        <input type="text" name="transaction_id" class="form-control"
                            placeholder="UPI / Razorpay / Cash Ref">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Activate Subscription</button>
                </div>
            </form>
        </div>
    </div>
@endsection
