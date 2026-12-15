@extends('layouts.app')

@section('title', 'LMSP — Forgot Password')

@section('content')
    <main class="py-5" style="margin-top: 70px;">
        <div class="container-xxl px-3 px-lg-4">
            <div class="row justify-content-center">
                <div class="col-xl-10">
                    <div class="card border-0 rounded-4 shadow-lg overflow-hidden">
                        <div class="row g-0">
                            {{-- Left Dark LMSP Info Panel --}}
                            <div
                                class="col-lg-5 p-4 p-md-5 text-white d-none d-lg-flex flex-column justify-content-between bg-dark position-relative">
                                <div>
                                    <span
                                        class="badge bg-white bg-opacity-10 text-info border border-white border-opacity-25 px-3 py-1 rounded-pill small mb-3">
                                        LMSP ACCOUNT RECOVERY
                                    </span>

                                    <h2 class="font-head fw-bold mt-2">Regain access to your study library.</h2>

                                    <p class="text-light text-opacity-75 small mt-3">
                                        Enter the email address registered with your LMSP admin account. We will send you
                                        a secure, time-limited password reset link.
                                    </p>

                                    <div class="d-flex flex-column gap-2 mt-4 text-light text-opacity-75 small">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-circle-check text-success"></i>
                                            <span>Instant password recovery link via email.</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-circle-check text-success"></i>
                                            <span>Encrypted one-time reset token (60-minute validity).</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-circle-check text-success"></i>
                                            <span>Your student, seat & fee data stays completely safe.</span>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="bg-white bg-opacity-10 border border-white border-opacity-10 rounded-3 p-3 mt-4">
                                    <div class="fw-bold small mb-2 text-white">Security Tip</div>
                                    <p class="text-light text-opacity-75 small mb-0">
                                        If you don't see the email in your inbox within a minute, please check your
                                        <strong>Spam / Promotions</strong> folder.
                                    </p>
                                </div>
                            </div>

                            {{-- Right Forgot Password Form Panel --}}
                            <div class="col-lg-7 p-4 p-md-5 bg-white">
                                <div class="mb-4">
                                    <span class="badge bg-primary-subtle text-primary fw-bold px-3 py-1 rounded-pill small">
                                        <i class="fa-solid fa-key me-1"></i> PASSWORD RECOVERY
                                    </span>
                                    <h1 class="font-head fw-bold mt-2">Forgot <span class="text-primary">Password?</span>
                                    </h1>
                                    <p class="text-muted small mb-0">Enter your registered admin email address below.</p>
                                </div>

                                @if (session('status'))
                                    <div class="alert alert-success py-2 small rounded-3 mb-3">
                                        <i class="fa-solid fa-circle-check me-1"></i> {{ session('status') }}
                                    </div>
                                @endif

                                @if ($errors->any())
                                    <div class="alert alert-danger py-2 small rounded-3 mb-3">
                                        @foreach ($errors->all() as $error)
                                            <div><i class="fa-solid fa-circle-exclamation me-1"></i> {{ $error }}
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <form id="forgotForm" method="POST" action="{{ route('password.email') }}" novalidate>
                                    @csrf
                                    <div class="mb-4">
                                        <label class="form-label small fw-bold text-secondary">
                                            Registered Email Address <span class="text-danger">*</span>
                                        </label>
                                        <input type="email"
                                            class="form-control form-control-lg fs-6 rounded-3 @error('email') is-invalid @enderror"
                                            id="email" name="email" value="{{ old('email') }}"
                                            placeholder="owner@example.com" autocomplete="email" required autofocus>
                                        <div class="invalid-feedback">
                                            Please enter a valid email address.
                                        </div>
                                        @error('email')
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-lg w-100 rounded-3 fw-bold">
                                        Send Password Reset Link <i class="fa-solid fa-paper-plane ms-2"></i>
                                    </button>

                                    <div class="d-flex align-items-center my-4">
                                        <hr class="flex-grow-1 my-0 text-secondary opacity-25">
                                        <span class="px-3 small text-muted text-uppercase fw-semibold">or</span>
                                        <hr class="flex-grow-1 my-0 text-secondary opacity-25">
                                    </div>

                                    <div class="p-3 bg-light rounded-3 text-center small text-secondary border">
                                        Remembered your password?
                                        <a href="{{ url('/library-loginLMSP') }}"
                                            class="text-primary fw-bold text-decoration-none">
                                            <i class="fa-solid fa-arrow-left me-1"></i> Back to Admin Login
                                        </a>
                                    </div>

                                    <div
                                        class="border-top mt-4 pt-3 d-flex justify-content-between align-items-center small text-muted">
                                        <span class="fw-bold text-secondary">
                                            <i class="fa-solid fa-book-open text-primary me-1"></i> LMSP
                                        </span>
                                        <span>&copy; {{ date('Y') }} LMSP · Study Library SaaS</span>
                                    </div>
                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection

@push('scripts')
    <script>
        const forgotForm = document.getElementById('forgotForm');
        const emailInput = document.getElementById('email');

        emailInput.addEventListener('input', () => {
            emailInput.classList.remove('is-invalid');
        });

        forgotForm.addEventListener('submit', function(e) {
            if (!emailInput.validity.valid || emailInput.value.trim() === '') {
                e.preventDefault();
                emailInput.classList.add('is-invalid');
                emailInput.focus();
                return;
            }

            const btn = forgotForm.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Sending Reset Link...';
        });
    </script>
@endpush
