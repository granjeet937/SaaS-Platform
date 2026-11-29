@extends('layouts.rgsmadmin')

@section('title', 'Support Tickets — LMSP Admin')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h5 class="fw-bold mb-0">Library Support Tickets</h5>
            <small class="text-muted">Respond to library queries — replies are emailed automatically</small>
        </div>
        <div class="btn-group btn-group-sm">
            @foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'all' => 'All'] as $k => $lbl)
                <a href="{{ url('/rgsmadmin/support-tickets?status=' . $k) }}"
                    class="btn {{ $status === $k ? 'btn-primary' : 'btn-outline-primary' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="row g-3">
        @forelse ($tickets as $ticket)
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <span class="badge bg-dark me-1">{{ $ticket->ticket_no }}</span>
                                <span class="badge bg-primary-subtle text-primary">{{ $ticket->category }}</span>
                                @if ($ticket->priority === 'high')
                                    <span class="badge bg-danger">HIGH PRIORITY</span>
                                @endif
                                <span class="fw-bold ms-2">{{ $ticket->library?->library_name }}</span>
                                <small class="text-muted">({{ $ticket->user?->email }})</small>
                            </div>
                            <small class="text-muted">{{ $ticket->created_at->format('d M Y, h:i A') }}</small>
                        </div>

                        <h6 class="fw-bold mb-1">{{ $ticket->subject }}</h6>
                        <p class="small text-muted mb-3">{{ $ticket->message }}</p>

                        <form method="POST" action="{{ route('rgsmadmin.tickets.reply', $ticket->id) }}"
                            class="bg-light p-3 rounded-3">
                            @csrf
                            <div class="row g-2 align-items-end">
                                <div class="col-md-8">
                                    <label class="form-label small fw-semibold mb-1">Admin Reply (will be emailed to
                                        library)</label>
                                    <textarea name="admin_reply" rows="2" class="form-control form-control-sm" placeholder="Write your response..."
                                        required>{{ $ticket->admin_reply }}</textarea>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Status</label>
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="open" {{ $ticket->status === 'open' ? 'selected' : '' }}>Open
                                        </option>
                                        <option value="in_progress"
                                            {{ $ticket->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                        <option value="resolved" {{ $ticket->status === 'resolved' ? 'selected' : '' }}>
                                            Resolved</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary btn-sm w-100">
                                        <i class="fa-solid fa-paper-plane me-1"></i> Send Reply
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                    No support tickets in this category.
                </div>
            </div>
        @endforelse
    </div>

    @if ($tickets->hasPages())
        <div class="mt-3">{{ $tickets->withQueryString()->links() }}</div>
    @endif
@endsection
