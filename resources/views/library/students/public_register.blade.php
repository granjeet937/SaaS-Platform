<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Student Registration — {{ $library->library_name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        .reg-card {
            max-width: 540px;
            width: 100%;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(15, 23, 42, 0.08);
        }
    </style>
</head>

<body class="d-flex align-items-center justify-content-center p-3">

    <div class="card border-0 reg-card overflow-hidden">
        <div class="bg-primary text-white p-4 text-center">
            <span class="badge bg-white text-primary rounded-pill px-3 py-1 mb-2 fw-semibold">
                ONLINE ADMISSION FORM
            </span>
            <h4 class="fw-bold mb-1">{{ $library->library_name }}</h4>
            <p class="small text-white-50 mb-0">
                {{ $library->city }}{{ $library->state ? ', ' . $library->state : '' }}
            </p>
        </div>

        <div class="card-body p-4">
            @if (session('submitted'))
                <div class="text-center py-4">
                    <div class="text-success mb-3" style="font-size: 3.2rem;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <h4 class="fw-bold mb-2">Registration Submitted!</h4>
                    <p class="text-muted small mb-4">
                        Your details have been sent to <strong>{{ $library->library_name }}</strong>.
                        Please meet the library admin at the desk to get your seat and fee plan activated.
                    </p>
                    <a href="{{ route('public.admission.form', $token) }}"
                        class="btn btn-outline-primary btn-sm rounded-pill px-4">
                        Register Another Student
                    </a>
                </div>
            @else
                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="publicAdmissionForm" method="POST" action="{{ route('public.admission.store', $token) }}"
                    enctype="multipart/form-data">
                    @csrf

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Full Name <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="name" id="studentNameInput" class="form-control"
                                value="{{ old('name') }}" placeholder="Enter your full name" maxlength="100" required>
                        </div>

                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold mb-1">
                                Mobile / WhatsApp Number <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light small fw-semibold">+91</span>
                                <input type="tel" name="mobile" id="studentMobileInput" class="form-control"
                                    value="{{ old('mobile') }}" placeholder="10-digit mobile" maxlength="10"
                                    pattern="[6-9][0-9]{9}" inputmode="numeric" required>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Joining Date <span
                                    class="text-danger">*</span></label>
                            <input type="date" name="admission_date" class="form-control"
                                value="{{ old('admission_date', date('Y-m-d')) }}" required>
                        </div>

                        {{-- Email + OTP Verification Block --}}
                        <div class="col-12">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label small fw-semibold mb-0">
                                        Email Address <span class="text-danger">*</span>
                                    </label>
                                    <span id="emailVerifiedBadge" class="badge bg-success d-none">
                                        <i class="fa-solid fa-circle-check me-1"></i> Verified
                                    </span>
                                </div>

                                <div class="input-group input-group-sm">
                                    <input type="email" name="email" id="studentEmailInput" class="form-control"
                                        value="{{ old('email') }}" placeholder="you@example.com" maxlength="100"
                                        required>
                                    <button type="button" id="sendOtpBtn" class="btn btn-primary fw-semibold px-3">
                                        Send OTP
                                    </button>
                                </div>

                                {{-- OTP Input Box (Shown after Send OTP) --}}
                                <div id="otpVerifyBox" class="mt-2 d-none">
                                    <div class="input-group input-group-sm">
                                        <input type="text" id="otpCodeInput"
                                            class="form-control font-monospace fw-bold" placeholder="Enter 6-digit OTP"
                                            maxlength="6" inputmode="numeric">
                                        <button type="button" id="verifyOtpBtn"
                                            class="btn btn-success fw-semibold px-3">
                                            Verify OTP
                                        </button>
                                    </div>
                                </div>

                                <div id="otpStatusMsg" class="small mt-1" style="font-size: 0.76rem;">
                                    We will send a 6-digit OTP to verify your email address.
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Guardian / Father Name</label>
                            <input type="text" name="guardian_name" class="form-control"
                                value="{{ old('guardian_name') }}" placeholder="Guardian name" maxlength="100">
                        </div>

                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Guardian Mobile</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light small fw-semibold">+91</span>
                                <input type="tel" name="guardian_mobile" class="form-control"
                                    value="{{ old('guardian_mobile') }}" placeholder="10-digit mobile"
                                    maxlength="10" pattern="[6-9][0-9]{9}" inputmode="numeric">
                            </div>
                        </div>

                        {{-- Auto-Resized & Compressed Photo Upload --}}
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Student Photo (Optional)</label>
                            <input type="file" name="photo" id="studentPhotoInput" class="form-control"
                                accept="image/*">
                            <div id="photoCompressStatus" class="small text-muted mt-1" style="font-size: 0.75rem;">
                                Any photo size is accepted — automatically resized for fast upload.
                            </div>
                            <div id="photoPreviewWrap" class="mt-2 d-none align-items-center gap-2">
                                <img id="photoPreviewImg" src="" alt="Preview"
                                    class="rounded-3 border object-fit-cover" style="width: 56px; height: 56px;">
                                <span id="photoSizeBadge"
                                    class="badge bg-success-subtle text-success border border-success-subtle"></span>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Full Address</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="House/Street, Village/City">{{ old('address') }}</textarea>
                        </div>

                        <div class="col-12 mt-3">
                            <button type="submit" id="submitRegBtn"
                                class="btn btn-primary w-100 py-2 fw-bold rounded-3" disabled>
                                <i class="fa-solid fa-lock me-1"></i> Verify Email to Submit
                            </button>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const sendOtpUrl = @json(route('public.admission.send-otp', $token));
            const verifyOtpUrl = @json(route('public.admission.verify-otp', $token));

            const nameInput = document.getElementById('studentNameInput');
            const mobileInput = document.getElementById('studentMobileInput');
            const emailInput = document.getElementById('studentEmailInput');
            const sendOtpBtn = document.getElementById('sendOtpBtn');
            const otpVerifyBox = document.getElementById('otpVerifyBox');
            const otpCodeInput = document.getElementById('otpCodeInput');
            const verifyOtpBtn = document.getElementById('verifyOtpBtn');
            const statusMsg = document.getElementById('otpStatusMsg');
            const verifiedBadge = document.getElementById('emailVerifiedBadge');
            const submitBtn = document.getElementById('submitRegBtn');

            const photoInput = document.getElementById('studentPhotoInput');
            const photoStatus = document.getElementById('photoCompressStatus');
            const photoPreviewWrap = document.getElementById('photoPreviewWrap');
            const photoPreviewImg = document.getElementById('photoPreviewImg');
            const photoSizeBadge = document.getElementById('photoSizeBadge');

            let isEmailVerified = false;
            let isCompressingPhoto = false;
            let resendTimer = null;

            // Enforce digits-only on mobile fields
            document.querySelectorAll('input[inputmode="numeric"]').forEach(el => {
                el.addEventListener('input', function() {
                    this.value = this.value.replace(/\D/g, '');
                });
            });

            // Auto Resize & Compress Any Uploaded Photo to Max 800x800 JPEG (~150-250 KB)
            function compressImageFile(file, maxDim = 800, quality = 0.82) {
                return new Promise((resolve, reject) => {
                    const reader = new FileReader();
                    reader.onerror = () => reject(new Error('Could not read image'));
                    reader.onload = function(event) {
                        const img = new Image();
                        img.onerror = () => reject(new Error('Invalid image file'));
                        img.onload = function() {
                            let width = img.width;
                            let height = img.height;

                            if (width > maxDim || height > maxDim) {
                                if (width > height) {
                                    height = Math.round((height * maxDim) / width);
                                    width = maxDim;
                                } else {
                                    width = Math.round((width * maxDim) / height);
                                    height = maxDim;
                                }
                            }

                            const canvas = document.createElement('canvas');
                            canvas.width = width;
                            canvas.height = height;

                            const ctx = canvas.getContext('2d');
                            ctx.fillStyle = '#ffffff';
                            ctx.fillRect(0, 0, width, height);
                            ctx.drawImage(img, 0, 0, width, height);

                            canvas.toBlob(
                                (blob) => {
                                    if (!blob) {
                                        reject(new Error('Compression failed'));
                                        return;
                                    }
                                    const baseName = (file.name || 'student_photo').replace(
                                        /\.[^/.]+$/, '');
                                    const compressedFile = new File([blob], `${baseName}.jpg`, {
                                        type: 'image/jpeg',
                                        lastModified: Date.now(),
                                    });
                                    resolve(compressedFile);
                                },
                                'image/jpeg',
                                quality
                            );
                        };
                        img.src = event.target.result;
                    };
                    reader.readAsDataURL(file);
                });
            }

            if (photoInput) {
                photoInput.addEventListener('change', async function() {
                    const file = this.files && this.files[0];
                    if (!file) {
                        photoPreviewWrap.classList.add('d-none');
                        photoPreviewWrap.classList.remove('d-flex');
                        photoStatus.className = 'small text-muted mt-1';
                        photoStatus.textContent =
                            'Any photo size is accepted — automatically resized for fast upload.';
                        return;
                    }

                    if (!file.type.startsWith('image/')) {
                        this.value = '';
                        photoStatus.className = 'small text-danger mt-1';
                        photoStatus.textContent = 'Please select a valid image file.';
                        return;
                    }

                    isCompressingPhoto = true;
                    const originalKB = Math.round(file.size / 1024);
                    photoStatus.className = 'small text-primary mt-1';
                    photoStatus.innerHTML =
                        '<i class="fa-solid fa-spinner fa-spin me-1"></i> Optimizing photo size...';

                    try {
                        const compressed = await compressImageFile(file, 800, 0.82);

                        // Replace input file with compressed file using DataTransfer
                        const dataTransfer = new DataTransfer();
                        dataTransfer.items.add(compressed);
                        photoInput.files = dataTransfer.files;

                        const newKB = Math.max(1, Math.round(compressed.size / 1024));
                        photoPreviewImg.src = URL.createObjectURL(compressed);
                        photoSizeBadge.textContent =
                            `Ready (${newKB} KB${originalKB > newKB ? ` • reduced from ${originalKB} KB` : ''})`;
                        photoPreviewWrap.classList.remove('d-none');
                        photoPreviewWrap.classList.add('d-flex');

                        photoStatus.className = 'small text-success mt-1';
                        photoStatus.textContent = 'Photo optimized and ready for upload.';
                    } catch (err) {
                        // Fallback: keep original file if browser canvas fails
                        photoStatus.className = 'small text-muted mt-1';
                        photoStatus.textContent = 'Photo selected.';
                    } finally {
                        isCompressingPhoto = false;
                    }
                });
            }

            const regForm = document.getElementById('publicAdmissionForm');
            if (regForm) {
                regForm.addEventListener('submit', function(e) {
                    if (isCompressingPhoto) {
                        e.preventDefault();
                        photoStatus.className = 'small text-warning-emphasis mt-1';
                        photoStatus.textContent = 'Please wait 1 second while photo finishes optimizing...';
                    }
                });
            }

            function setStatus(text, type = 'muted') {
                statusMsg.className = `small mt-1 text-${type}`;
                statusMsg.textContent = text;
            }

            function startResendCooldown(seconds) {
                clearInterval(resendTimer);
                let remaining = seconds;
                sendOtpBtn.disabled = true;
                sendOtpBtn.textContent = `Resend (${remaining}s)`;

                resendTimer = setInterval(() => {
                    remaining--;
                    if (remaining <= 0) {
                        clearInterval(resendTimer);
                        if (!isEmailVerified) {
                            sendOtpBtn.disabled = false;
                            sendOtpBtn.textContent = 'Resend OTP';
                        }
                    } else {
                        sendOtpBtn.textContent = `Resend (${remaining}s)`;
                    }
                }, 1000);
            }

            if (sendOtpBtn) {
                sendOtpBtn.addEventListener('click', async function() {
                    const email = (emailInput.value || '').trim();
                    if (!email || !email.includes('@')) {
                        emailInput.focus();
                        setStatus('Please enter a valid email address first.', 'danger');
                        return;
                    }

                    sendOtpBtn.disabled = true;
                    sendOtpBtn.textContent = 'Sending...';
                    setStatus('Sending 6-digit OTP to your email...', 'primary');

                    try {
                        const res = await fetch(sendOtpUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                email: email,
                                name: nameInput?.value || '',
                            }),
                        });

                        const data = await res.json();

                        if (!res.ok || !data.ok) {
                            sendOtpBtn.disabled = false;
                            sendOtpBtn.textContent = 'Send OTP';
                            setStatus(data.message || 'Failed to send OTP.', 'danger');
                            return;
                        }

                        otpVerifyBox.classList.remove('d-none');
                        otpCodeInput.focus();
                        setStatus(data.message, 'success');
                        startResendCooldown(45);
                    } catch (err) {
                        sendOtpBtn.disabled = false;
                        sendOtpBtn.textContent = 'Send OTP';
                        setStatus('Network error. Please try again.', 'danger');
                    }
                });
            }

            if (verifyOtpBtn) {
                verifyOtpBtn.addEventListener('click', async function() {
                    const email = (emailInput.value || '').trim();
                    const otp = (otpCodeInput.value || '').trim();

                    if (otp.length !== 6) {
                        otpCodeInput.focus();
                        setStatus('Please enter the 6-digit OTP sent to your email.', 'danger');
                        return;
                    }

                    verifyOtpBtn.disabled = true;
                    verifyOtpBtn.textContent = 'Checking...';

                    try {
                        const res = await fetch(verifyOtpUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                email,
                                otp
                            }),
                        });

                        const data = await res.json();

                        if (!res.ok || !data.ok) {
                            verifyOtpBtn.disabled = false;
                            verifyOtpBtn.textContent = 'Verify OTP';
                            setStatus(data.message || 'Invalid OTP.', 'danger');
                            return;
                        }

                        // Mark Verified & Unlock Submit
                        isEmailVerified = true;
                        clearInterval(resendTimer);
                        emailInput.readOnly = true;
                        emailInput.classList.add('bg-white', 'border-success');
                        sendOtpBtn.classList.add('d-none');
                        otpVerifyBox.classList.add('d-none');
                        verifiedBadge.classList.remove('d-none');
                        setStatus(data.message, 'success');

                        submitBtn.disabled = false;
                        submitBtn.innerHTML =
                            '<i class="fa-solid fa-paper-plane me-1"></i> Submit Registration';
                    } catch (err) {
                        verifyOtpBtn.disabled = false;
                        verifyOtpBtn.textContent = 'Verify OTP';
                        setStatus('Verification failed. Please try again.', 'danger');
                    }
                });
            }
        });
    </script>

</body>

</html>
