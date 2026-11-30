@extends('layouts.library')

@section('title', 'Help & Support — ' . ($library->library_name ?? 'LMSP'))

@section('content')
    <div class="container-fluid py-2 py-md-3 px-2 px-md-3">
        {{-- Header --}}
        <div
            class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-0 fs-5 fs-md-4">Help & Support Center</h4>
                <small class="text-muted">Need help with seats, shifts, kiosk attendance, or billing? Raise a ticket or check
                    guides below.</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="https://wa.me/918850821988?text={{ urlencode('Hi LMSP Support, Library: ' . $library->library_name . ' (' . $library->library_code . ')') }}"
                    target="_blank" rel="noopener" class="btn btn-success btn-sm rounded-3 px-3 flex-grow-1 flex-md-grow-0">
                    <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp Support
                </a>
                <a href="mailto:lmspsupport@aqviontech.com"
                    class="btn btn-outline-primary btn-sm rounded-3 px-3 flex-grow-1 flex-md-grow-0">
                    <i class="fa-solid fa-envelope me-1"></i> Email Us
                </a>
            </div>
        </div>

        <div class="row g-3 g-md-4">
            {{-- Left Column: Raise Support Ticket --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white py-3 px-3 px-md-4 border-bottom">
                        <h6 class="fw-bold mb-0"><i class="fa-solid fa-headset text-primary me-2"></i>Raise a Support Ticket
                        </h6>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        @if ($errors->any())
                            <div class="alert alert-danger small rounded-3 py-2">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('library.support.store') }}">
                            @csrf
                            <div class="row g-2 mb-3">
                                <div class="col-7">
                                    <label class="form-label small fw-semibold">Category</label>
                                    <select name="category" class="form-select rounded-3" required>
                                        @foreach (['Seats & Shifts', 'Kiosk Attendance', 'Fees & Billing', 'Subscription & Plan', 'Technical Issue'] as $cat)
                                            <option value="{{ $cat }}" @selected(old('category') === $cat)>
                                                {{ $cat }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-5">
                                    <label class="form-label small fw-semibold">Priority</label>
                                    <select name="priority" class="form-select rounded-3" required>
                                        <option value="normal" @selected(old('priority', 'normal') === 'normal')>Normal</option>
                                        <option value="high" @selected(old('priority') === 'high')>High (Urgent)</option>
                                        <option value="low" @selected(old('priority') === 'low')>Low</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Subject</label>
                                <input type="text" name="subject" value="{{ old('subject') }}"
                                    class="form-control rounded-3"
                                    placeholder="e.g., Seat shift overlap issue in Morning slot" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Describe Your Issue</label>
                                <textarea name="message" rows="4" class="form-control rounded-3" placeholder="Explain the issue in detail..."
                                    required>{{ old('message') }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
                                <i class="fa-solid fa-paper-plane me-1"></i> Submit Ticket
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Quick FAQs Accordion --}}
                <div class="card border-0 shadow-sm rounded-4 mt-3 mt-md-4">
                    <div class="card-header bg-white py-3 px-3 px-md-4 border-bottom">
                        <h6 class="fw-bold mb-0"><i class="fa-solid fa-book-open text-info me-2"></i>Quick Setup Guides</h6>
                    </div>
                    <div class="card-body p-2 p-md-3">
                        <div class="accordion accordion-flush" id="lmspFaq">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed fw-semibold small" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#faq1">
                                        How does Multi-Shift Seat Sharing work?
                                    </button>
                                </h2>
                                <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#lmspFaq">
                                    <div class="accordion-body small text-muted">
                                        You can assign the same physical seat to different students across non-overlapping
                                        shifts (e.g., Morning 6 AM–12 PM and Evening 4 PM–10 PM). Full-day seats
                                        automatically lock all shifts for that seat.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed fw-semibold small" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#faq2">
                                        How do I run Self Attendance Kiosk safely?
                                    </button>
                                </h2>
                                <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#lmspFaq">
                                    <div class="accordion-body small text-muted">
                                        Open Kiosk Mode on your reception tablet/PC. Students enter the first 4 digits of
                                        their mobile number to Check In or Check Out. Exiting Kiosk Mode requires your Admin
                                        password.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed fw-semibold small" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#faq3">
                                        How do 30-day billing cycles & fee receipts work?
                                    </button>
                                </h2>
                                <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#lmspFaq">
                                    <div class="accordion-body small text-muted">
                                        Each student admission creates a 30-day validity cycle from their joining/renewal
                                        date. Collecting fees generates an instant digital receipt and extends validity by
                                        30 days.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: My Support Tickets --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div
                        class="card-header bg-white py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0"><i class="fa-solid fa-ticket text-primary me-2"></i>Your Support Tickets
                        </h6>
                        <span class="badge bg-light text-dark border">{{ $tickets->total() }} Total</span>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        @forelse ($tickets as $ticket)
                            <div
                                class="border rounded-4 p-3 mb-3 {{ $ticket->status === 'resolved' ? 'bg-light bg-opacity-50' : '' }}">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div class="d-flex flex-wrap gap-1">
                                        <span
                                            class="badge bg-secondary-subtle text-secondary">{{ $ticket->ticket_no }}</span>
                                        <span class="badge bg-primary-subtle text-primary">{{ $ticket->category }}</span>
                                        @if ($ticket->priority === 'high')
                                            <span class="badge bg-danger-subtle text-danger">High Priority</span>
                                        @endif
                                    </div>
                                    <div>
                                        @if ($ticket->status === 'resolved')
                                            <span class="badge bg-success-subtle text-success"><i
                                                    class="fa-solid fa-check me-1"></i>Resolved</span>
                                        @elseif ($ticket->status === 'in_progress')
                                            <span class="badge bg-info-subtle text-info">In Progress</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning">Open</span>
                                        @endif
                                    </div>
                                </div>

                                <h6 class="fw-bold mb-1">{{ $ticket->subject }}</h6>
                                <p class="small text-muted mb-2" style="white-space: pre-line;">{{ $ticket->message }}
                                </p>

                                @if ($ticket->admin_reply)
                                    <div
                                        class="bg-primary bg-opacity-10 border-start border-3 border-primary rounded-3 p-2 px-3 mt-2 small">
                                        <div class="fw-bold text-primary mb-1"><i class="fa-solid fa-reply me-1"></i>LMSP
                                            Support Response:</div>
                                        <div class="text-dark" style="white-space: pre-line;">{{ $ticket->admin_reply }}
                                        </div>
                                    </div>
                                @endif

                                <div class="text-muted mt-2" style="font-size: 11px;">
                                    Submitted {{ $ticket->created_at->diffForHumans() }}
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-5 text-muted">
                                <i class="fa-regular fa-life-ring fa-2x mb-2 opacity-50"></i>
                                <p class="mb-0">No support tickets raised yet.</p>
                            </div>
                        @endforelse

                        @if ($tickets->hasPages())
                            <div class="mt-3">{{ $tickets->links() }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
