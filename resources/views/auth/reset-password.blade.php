@extends('layouts.app')

@section('title', 'LMSP — Set New Password')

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
                                        LMSP SECURE RESET
                                    </span>

                                    <h2 class="font-head fw-bold mt-2">Create a strong new password.</h2>

                                    <p class="text-light text-opacity-75 small mt-3">
                                        Set a new password for your study library admin account. Once updated, you can
                                        sign in immediately with your new credentials.
                                    </p>

                                    <div class="d-flex flex-column gap-2 mt-4 text-light text-opacity-75 small">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-circle-check text-success"></i>
                                            <span>Use at least 8 characters.</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-circle-check text-success"></i>
                                            <span>Combine letters, numbers & symbols for safety.</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-circle-check text-success"></i>
                                            <span>Also protects your Reception Attendance Kiosk exit.</span>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="bg-white bg-opacity-10 border border-white border-opacity-10 rounded-3 p-3 mt-4">
                                    <div class="fw-bold small mb-1 text-white">
                                        <i class="fa-solid fa-shield-halved text-info me-1"></i> Admin Kiosk Reminder
                                    </div>
                                    <p class="text-light text-opacity-75 small mb-0">
                                        Your updated login password will also be used to unlock and exit the Student
                                        Self-Attendance Kiosk mode.
                                    </p>
                                </div>
                            </div>

                            {{-- Right Reset Password Form Panel --}}
                            <div class="col-lg-7 p-4 p-md-5 bg-white">
                                <div class="mb-4">
                                    <span class="badge bg-primary-subtle text-primary fw-bold px-3 py-1 rounded-pill small">
                                        <i class="fa-solid fa-lock-open me-1"></i> NEW PASSWORD
                                    </span>
                                    <h1 class="font-head fw-bold mt-2">Reset <span class="text-primary">Password.</span>
                                    </h1>
                                    <p class="text-muted small mb-0">Enter and confirm your new account password below.</p>
                                </div>

                                @if ($errors->any())
                                    <div class="alert alert-danger py-2 small rounded-3 mb-3">
                                        @foreach ($errors->all() as $error)
                                            <div><i class="fa-solid fa-circle-exclamation me-1"></i> {{ $error }}
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <form id="resetForm" method="POST" action="{{ route('password.update') }}" novalidate>
                                    @csrf
                                    <input type="hidden" name="token" value="{{ $token }}">

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary">
                                            Account Email <span class="text-danger">*</span>
                                        </label>
                                        <input type="email" class="form-control form-control-lg fs-6 rounded-3 bg-light"
                                            id="email" name="email" value="{{ old('email', $email) }}" readonly
                                            required>
                                    </div>

                                    {{-- New Password --}}
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary">
                                            New Password <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="password"
                                                class="form-control form-control-lg fs-6 rounded-start-3 @error('password') is-invalid @enderror"
                                                id="password" name="password" placeholder="Minimum 8 characters"
                                                autocomplete="new-password" minlength="8" required autofocus>
                                            <button class="btn btn-outline-secondary border-start-0 rounded-end-3"
                                                type="button" id="toggleNewPwd" aria-label="Show password">
                                                <i class="fa-solid fa-eye text-secondary"></i>
                                            </button>
                                            <div class="invalid-feedback">
                                                Password must contain at least 8 characters.
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Confirm Password --}}
                                    <div class="mb-4">
                                        <label class="form-label small fw-bold text-secondary">
                                            Confirm New Password <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="password" class="form-control form-control-lg fs-6 rounded-start-3"
                                                id="password_confirmation" name="password_confirmation"
                                                placeholder="Re-enter new password" autocomplete="new-password"
                                                minlength="8" required>
                                            <button class="btn btn-outline-secondary border-start-0 rounded-end-3"
                                                type="button" id="toggleConfirmPwd" aria-label="Show confirm password">
                                                <i class="fa-solid fa-eye text-secondary"></i>
                                            </button>
                                            <div class="invalid-feedback" id="confirmFeedback">
                                                Passwords must match (minimum 8 characters).
                                            </div>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-lg w-100 rounded-3 fw-bold">
                                        Update Password & Sign In <i class="fa-solid fa-check ms-2"></i>
                                    </button>

                                    <div class="p-3 bg-light rounded-3 text-center small text-secondary border mt-4">
                                        Back to
                                        <a href="{{ url('/library-loginLMSP') }}"
                                            class="text-primary fw-bold text-decoration-none">Admin Login</a>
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
        const resetForm = document.getElementById('resetForm');
        const newPwd = document.getElementById('password');
        const confirmPwd = document.getElementById('password_confirmation');

        function bindToggle(btnId, inputEl) {
            document.getElementById(btnId).addEventListener('click', function() {
                const icon = this.querySelector('i');
                const isPassword = inputEl.type === 'password';
                inputEl.type = isPassword ? 'text' : 'password';
                icon.classList.toggle('fa-eye', !isPassword);
                icon.classList.toggle('fa-eye-slash', isPassword);
            });
        }

        bindToggle('toggleNewPwd', newPwd);
        bindToggle('toggleConfirmPwd', confirmPwd);

        [newPwd, confirmPwd].forEach(el => {
            el.addEventListener('input', () => el.classList.remove('is-invalid'));
        });

        resetForm.addEventListener('submit', function(e) {
            let valid = true;

            if (newPwd.value.trim().length < 8) {
                newPwd.classList.add('is-invalid');
                valid = false;
            }

            if (confirmPwd.value.trim().length < 8 || confirmPwd.value !== newPwd.value) {
                confirmPwd.classList.add('is-invalid');
                valid = false;
            }

            if (!valid) {
                e.preventDefault();
                document.querySelector('.is-invalid')?.focus();
                return;
            }

            const btn = resetForm.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Updating Password...';
        });
    </script>
@endpush
