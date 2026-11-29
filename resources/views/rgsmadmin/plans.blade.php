@extends('layouts.rgsmadmin')

@section('title', 'Pricing Plans CMS — LMSP')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h5 class="fw-bold mb-0">Website Pricing Plans (CMS)</h5>
            <small class="text-muted">Changes here reflect live on the LMSP Home Page & Registration</small>
        </div>
        <button class="btn btn-primary rounded-3 px-3" data-bs-toggle="modal" data-bs-target="#createPlanModal">
            <i class="fa-solid fa-plus me-1"></i> Add New Plan
        </button>
    </div>

    <div class="row g-4">
        @forelse ($plans as $plan)
            <div class="col-md-6 col-xl-3">
                <div
                    class="card border-0 shadow-sm rounded-4 h-100 {{ $plan->is_popular ? 'border border-2 border-primary' : '' }}">
                    <div class="card-body d-flex flex-column p-4">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="fw-bold mb-0">{{ $plan->name }}</h5>
                            @if ($plan->is_popular)
                                <span class="badge bg-primary">POPULAR</span>
                            @endif
                        </div>

                        <div class="fs-2 fw-bold text-primary mb-1">
                            ₹{{ number_format($plan->price, 0) }}
                            <small class="fs-6 text-muted fw-normal">/ {{ $plan->duration_label }}</small>
                        </div>
                        <small class="text-muted mb-3">Validity: {{ $plan->duration_days }} days</small>

                        <ul class="list-unstyled small text-muted mb-4 d-flex flex-column gap-2">
                            @foreach ($plan->features ?? [] as $feat)
                                <li><i class="fa-solid fa-check text-success me-2"></i>{{ $feat }}</li>
                            @endforeach
                        </ul>

                        <div class="mt-auto d-flex gap-2 pt-2 border-top">
                            <button class="btn btn-outline-primary btn-sm flex-grow-1" data-bs-toggle="modal"
                                data-bs-target="#editPlanModal{{ $plan->id }}">
                                <i class="fa-solid fa-pen me-1"></i> Edit
                            </button>

                            <form method="POST" action="{{ route('rgsmadmin.plans.delete', $plan->id) }}"
                                onsubmit="return confirm('Delete {{ $plan->name }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Edit Plan Modal --}}
            <div class="modal fade" id="editPlanModal{{ $plan->id }}" tabindex="-1">
                <div class="modal-dialog">
                    <form method="POST" action="{{ route('rgsmadmin.plans.update', $plan->id) }}"
                        class="modal-content rounded-4">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold">Edit Plan — {{ $plan->name }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Plan Name</label>
                                <input type="text" name="name" class="form-control" value="{{ $plan->name }}"
                                    required>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Price (₹)</label>
                                    <input type="number" name="price" class="form-control" value="{{ $plan->price }}"
                                        min="0" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Days</label>
                                    <input type="number" name="duration_days" class="form-control"
                                        value="{{ $plan->duration_days }}" min="1" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Label</label>
                                    <input type="text" name="duration_label" class="form-control"
                                        value="{{ $plan->duration_label }}" placeholder="month / 14 days" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Features (One per line)</label>
                                <textarea name="features_text" rows="5" class="form-control" required>{{ implode("\n", $plan->features ?? []) }}</textarea>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_popular" value="1"
                                    id="pop{{ $plan->id }}" {{ $plan->is_popular ? 'checked' : '' }}>
                                <label class="form-check-label small" for="pop{{ $plan->id }}">Mark as Most Popular
                                    Plan</label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                    No pricing plans added yet. Click <strong>Add New Plan</strong> to publish plans to your homepage.
                </div>
            </div>
        @endforelse
    </div>

    {{-- Create Plan Modal --}}
    <div class="modal fade" id="createPlanModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('rgsmadmin.plans.store') }}" class="modal-content rounded-4">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Add New Pricing Plan</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Plan Name</label>
                        <input type="text" name="name" class="form-control"
                            placeholder="Starter / Pro / Enterprise" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Price (₹)</label>
                            <input type="number" name="price" class="form-control" placeholder="499" min="0"
                                required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Days</label>
                            <input type="number" name="duration_days" class="form-control" value="30"
                                min="1" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Label</label>
                            <input type="text" name="duration_label" class="form-control" value="month" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Features (One per line)</label>
                        <textarea name="features_text" rows="5" class="form-control"
                            placeholder="Up to 60 Seats&#10;Multi-Shift Management&#10;Kiosk Attendance Mode&#10;Automated Email Receipts"
                            required></textarea>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_popular" value="1"
                            id="popNew">
                        <label class="form-check-label small" for="popNew">Mark as Most Popular Plan</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Plan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
