<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Self Attendance Kiosk — {{ $library->library_name ?? 'LMSP' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-grad: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            --bg-grad: radial-gradient(circle at top right, #1e293b 0%, #0f172a 55%, #090d16 100%);
        }

        html,
        body {
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            padding: 0;
            background: var(--bg-grad);
            color: #fff;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
            -webkit-tap-highlight-color: transparent;
        }

        .kiosk-shell {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 12px;
            padding: max(10px, env(safe-area-inset-top)) max(12px, env(safe-area-inset-right)) max(12px, env(safe-area-inset-bottom)) max(12px, env(safe-area-inset-left));
        }

        .top-glass-bar {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 16px;
            max-width: 640px;
            width: 100%;
            margin: 0 auto;
        }

        .live-dot {
            width: 8px;
            height: 8px;
            background: #22c55e;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
            box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
            animation: pulseGreen 1.8s infinite;
        }

        @keyframes pulseGreen {
            0% {
                box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
            }

            70% {
                box-shadow: 0 0 0 8px rgba(34, 197, 94, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(34, 197, 94, 0);
            }
        }

        .kiosk-main {
            width: 100%;
            margin: auto 0;
        }

        .kiosk-card {
            background: #ffffff;
            color: #0f172a;
            border-radius: 22px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.08);
            max-width: 540px;
            width: 100%;
            margin: 0 auto;
            padding: 24px;
            position: relative;
            overflow: hidden;
        }

        .kiosk-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--primary-grad);
        }

        .kiosk-badge {
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #bfdbfe;
            font-size: 0.7rem;
            letter-spacing: 0.07em;
            font-weight: 700;
        }

        .digit-input-group {
            display: flex;
            align-items: stretch;
            gap: 8px;
        }

        .digit-display {
            font-size: 1.7rem;
            letter-spacing: 0.35rem;
            font-weight: 800;
            text-align: center;
            background: #f8fafc;
            border: 2px solid #cbd5e1;
            border-radius: 14px;
            height: 56px;
            color: #0f172a;
            transition: all 0.2s ease;
            min-width: 0;
            width: 100%;
        }

        .digit-display:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.16);
            background: #ffffff;
            outline: none;
        }

        .digit-display::placeholder {
            color: #94a3b8;
            letter-spacing: 0.35rem;
        }

        .btn-clear-input {
            height: 56px;
            padding: 0 15px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 0.85rem;
            background: #fef2f2;
            border: 2px solid #fecaca;
            color: #dc2626;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.15s ease;
        }

        .btn-clear-input:hover,
        .btn-clear-input:active {
            background: #fee2e2;
            border-color: #fca5a5;
            color: #b91c1c;
        }

        #resultsContainer {
            max-height: 46vh;
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
            padding-right: 2px;
        }

        .student-match-btn {
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            transition: all 0.18s ease;
            text-align: left;
            background: #ffffff;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
            white-space: normal;
            padding: 12px;
            width: 100%;
            max-width: 100%;
            overflow: hidden;
            display: block;
        }

        .student-match-btn:hover,
        .student-match-btn:active {
            border-color: #2563eb;
            background: #f8faff;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.12);
        }

        .student-match-layout {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            width: 100%;
            min-width: 0;
        }

        .student-info-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            flex: 1 1 auto;
            overflow: hidden;
        }

        .student-text-wrap {
            min-width: 0;
            flex: 1 1 auto;
            overflow: hidden;
        }

        .shift-text {
            font-size: 0.72rem;
            line-height: 1.35;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .student-avatar {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--primary-grad);
            color: #fff;
            font-weight: 700;
            font-size: 0.98rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .action-pill-in,
        .action-pill-out {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.74rem;
            padding: 6px 12px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .action-pill-in {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
        }

        .action-pill-out {
            background: #dbeafe;
            color: #1d4ed8;
            border: 1px solid #93c5fd;
        }

        /* Mobile Phones */
        @media (max-width: 575.98px) {
            .kiosk-card {
                padding: 18px 14px;
                border-radius: 18px;
            }

            .kiosk-card h4 {
                font-size: 1.2rem;
            }

            .digit-display {
                font-size: 1.45rem;
                letter-spacing: 0.22rem;
                height: 50px;
            }

            .digit-display::placeholder {
                letter-spacing: 0.22rem;
            }

            .btn-clear-input {
                height: 50px;
                padding: 0 12px;
                font-size: 0.8rem;
            }

            #resultsContainer {
                max-height: 44vh;
            }

            .student-match-layout {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }

            .action-pill-in,
            .action-pill-out {
                width: 100%;
                padding: 7px 12px;
                font-size: 0.8rem;
            }
        }

        /* Extra Small Phones (<=360px): icon-only Clear button */
        @media (max-width: 360px) {
            .clear-text {
                display: none;
            }

            .btn-clear-input {
                width: 50px;
                padding: 0;
            }

            .kiosk-title-text {
                font-size: 0.92rem !important;
            }
        }

        /* Landscape short screens (e.g. rotated phones) */
        @media (max-height: 540px) and (orientation: landscape) {
            .kiosk-main {
                margin: 0;
            }

            .kiosk-card {
                padding: 14px 18px;
                max-width: 560px;
            }

            #resultsContainer {
                max-height: 36vh;
            }
        }

        /* Idle Video Screen */
        #idleScreen {
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: #000;
            display: none;
            cursor: pointer;
        }

        #idleScreen.active {
            display: block;
        }

        #idleVideo {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .idle-hint {
            position: absolute;
            left: 50%;
            bottom: max(24px, env(safe-area-inset-bottom));
            transform: translateX(-50%);
            background: rgba(0, 0, 0, 0.65);
            color: #fff;
            padding: 10px 22px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.9rem;
            white-space: nowrap;
        }
    </style>
</head>

<body>
    <div class="kiosk-shell">
        {{-- Top Glass Bar (No Sidebar / No Admin Links) --}}
        <div class="top-glass-bar d-flex justify-content-between align-items-center py-2 px-3 gap-2">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="live-dot"></span>
                <div class="min-w-0">
                    <div class="fw-bold fs-6 lh-sm text-truncate kiosk-title-text notranslate">
                        {{ $library->library_name ?? 'Study Library' }}
                    </div>
                    <div class="text-white-50 text-truncate" style="font-size: 0.72rem;" id="liveClock">
                        {{ now()->format('d M Y • h:i:s A') }}
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold flex-shrink-0"
                data-bs-toggle="modal" data-bs-target="#unlockModal">
                <i class="fa-solid fa-lock me-1"></i> Exit
            </button>
        </div>

        {{-- Center Self-Check-In Card --}}
        <div class="kiosk-main">
            <div class="kiosk-card">
                <div class="text-center mb-3">
                    <span class="badge kiosk-badge rounded-pill px-3 py-1 mb-2">
                        <i class="fa-solid fa-fingerprint me-1"></i> SELF ATTENDANCE KIOSK
                    </span>
                    <h4 class="fw-bold mb-1">Mark Your Attendance</h4>
                    <p class="text-muted small mb-0">Tap below and enter the first 4 digits of your mobile number</p>
                </div>

                {{-- Persistent Alert Banner --}}
                <div id="punchAlert" class="alert d-none text-center py-3 px-3 rounded-4 mb-3 shadow-sm" role="alert">
                </div>

                {{-- Native Numeric Keypad Input + Clear Button --}}
                <div class="digit-input-group mb-2">
                    <input type="tel" id="mobileDigitsInput" class="form-control digit-display" maxlength="10"
                        inputmode="numeric" pattern="[0-9]*" placeholder="••••" autocomplete="off" autofocus>
                    <button type="button" id="btnClear" class="btn btn-clear-input" title="Clear input">
                        <i class="fa-solid fa-xmark"></i>
                        <span class="clear-text">Clear</span>
                    </button>
                </div>

                {{-- Matching Students Results --}}
                <div id="resultsContainer" class="mt-2"></div>
            </div>
        </div>

        <div class="text-center text-white-50 small pb-1" style="font-size: 0.75rem;">
            <i class="fa-solid fa-shield-halved me-1"></i> Protected Kiosk Mode • LMSP
        </div>
    </div>

    {{-- Idle Video Screen (15 second tak koi activity na ho) --}}
    <div id="idleScreen">
        <video id="idleVideo" muted loop playsinline preload="auto"
            data-mobile="{{ asset('image/screensaver-mobile.mp4') }}"
            data-laptop="{{ asset('image/screensaver-laptop.mp4') }}"></video>
        <div class="idle-hint">Touch to mark attendance</div>
    </div>

    {{-- Admin Unlock Modal --}}
    <div class="modal fade" id="unlockModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content text-dark border-0 shadow-lg rounded-4">
                <form id="unlockForm" autocomplete="off">
                    <div class="modal-header border-0 pb-1">
                        <h6 class="modal-title fw-bold">
                            <i class="fa-solid fa-shield-halved text-danger me-1"></i> Admin Verification
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body pt-1">
                        <p class="small text-muted mb-2">Enter your admin password to unlock and return to the
                            dashboard:</p>
                        <div id="dynamicPasswordSlot"></div>
                        <div id="unlockError" class="text-danger small mt-1 d-none"></div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="submit" id="unlockSubmitBtn" class="btn btn-danger w-100 fw-semibold rounded-3">
                            <i class="fa-solid fa-unlock me-1"></i> Unlock & Exit
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const inputEl = document.getElementById('mobileDigitsInput');
            const resultsEl = document.getElementById('resultsContainer');
            const punchAlert = document.getElementById('punchAlert');
            const unlockModalEl = document.getElementById('unlockModal');
            const unlockModal = new bootstrap.Modal(unlockModalEl);
            let isPunching = false;
            let searchTimer = null;

            // 1. Live IST Clock
            setInterval(() => {
                const now = new Date();
                document.getElementById('liveClock').textContent = now.toLocaleString('en-IN', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true
                });
            }, 1000);

            // 2. Prevent accidental back navigation without admin password
            history.pushState(null, '', location.href);
            window.addEventListener('popstate', function() {
                history.pushState(null, '', location.href);
                hideIdleScreen();
                unlockModal.show();
            });

            function clearKioskAlert(resetInput = true) {
                punchAlert.classList.add('d-none');
                punchAlert.innerHTML = '';
                if (resetInput) {
                    inputEl.value = '';
                    resultsEl.innerHTML = '';
                }
                inputEl.focus();
            }

            function showPersistentAlert(type, title, message) {
                resultsEl.innerHTML = '';
                inputEl.value = '';

                const alertClass = type === 'success' ?
                    'alert-success border-success' :
                    (type === 'primary' ? 'alert-primary border-primary' : 'alert-danger border-danger');

                const btnClass = type === 'success' ?
                    'btn-success' :
                    (type === 'primary' ? 'btn-primary' : 'btn-danger');

                const iconClass = type === 'danger' ?
                    'fa-triangle-exclamation' :
                    'fa-circle-check';

                punchAlert.className = `alert ${alertClass} text-center py-3 px-3 rounded-4 mb-3 shadow-sm border`;
                punchAlert.innerHTML = `
                    <div class="fw-bold mb-1">
                        <i class="fa-solid ${iconClass} me-1"></i> ${title}
                    </div>
                    <div class="small fw-semibold mb-3">${message}</div>
                    <button type="button" id="kioskAlertOkBtn" class="btn ${btnClass} btn-sm px-5 fw-bold rounded-pill">
                        OK
                    </button>
                `;
                punchAlert.classList.remove('d-none');

                document.getElementById('kioskAlertOkBtn').addEventListener('click', function() {
                    clearKioskAlert(true);
                });

                resetIdleTimer();
            }

            function triggerSearch() {
                const digits = inputEl.value.replace(/\D/g, '');
                inputEl.value = digits;
                clearTimeout(searchTimer);

                if (digits.length < 4) {
                    resultsEl.innerHTML = '';
                    return;
                }

                if (!punchAlert.classList.contains('d-none')) {
                    punchAlert.classList.add('d-none');
                    punchAlert.innerHTML = '';
                }

                searchTimer = setTimeout(() => {
                    resultsEl.innerHTML =
                        '<div class="text-center text-muted small py-2"><i class="fa-solid fa-spinner fa-spin me-1"></i> Searching student profile...</div>';

                    fetch(`/library/attendance/kiosk/search?q=${encodeURIComponent(digits)}`)
                        .then(res => res.json())
                        .then(data => {
                            if (inputEl.value !== digits) return;
                            renderStudents(data.students || []);
                        })
                        .catch(() => {
                            if (inputEl.value !== digits) return;
                            resultsEl.innerHTML =
                                '<div class="text-center text-danger small py-2">Network error. Please try again.</div>';
                        });
                }, 160);
            }

            function getInitials(name) {
                return (name || 'ST')
                    .trim()
                    .split(/\s+/)
                    .slice(0, 2)
                    .map(part => part[0].toUpperCase())
                    .join('');
            }

            function renderStudents(students) {
                if (!students.length) {
                    resultsEl.innerHTML =
                        '<div class="alert alert-warning py-2 px-3 small text-center rounded-3 mb-0"><i class="fa-solid fa-circle-exclamation me-1"></i> No active student found matching these digits.</div>';
                    return;
                }

                resultsEl.innerHTML = students.map(st => {
                    const isInside = st.state === 'inside';
                    const initials = getInitials(st.name);

                    const avatarHtml = st.photo_url ?
                        `<img src="${st.photo_url}" alt="${initials}"
                              class="rounded-3 object-fit-cover border flex-shrink-0"
                              style="width:44px;height:44px;"
                              onerror="this.outerHTML='<div class=&quot;student-avatar&quot;>${initials}</div>'">` :
                        `<div class="student-avatar">${initials}</div>`;

                    const badgeHtml = isInside ?
                        `<span class="action-pill-out"><i class="fa-solid fa-right-from-bracket me-1"></i>Check Out</span>` :
                        `<span class="action-pill-in"><i class="fa-solid fa-right-to-bracket me-1"></i>Check In</span>`;

                    const shiftLine = st.shift_timing ?
                        `${st.shift_name} (${st.shift_timing})` :
                        st.shift_name;

                    const timeNote = isInside && st.check_in_time ?
                        `<div class="text-primary fw-semibold" style="font-size:0.72rem;"><i class="fa-regular fa-clock me-1"></i>In at ${st.check_in_time}</div>` :
                        (st.check_out_time ?
                            `<div class="text-muted" style="font-size:0.72rem;">Last out: ${st.check_out_time}</div>` :
                            '');

                    return `
                        <button type="button" class="btn student-match-btn mb-2"
                                onclick="punchStudent(${st.id})">
                            <div class="student-match-layout">
                                <div class="student-info-wrap">
                                    ${avatarHtml}
                                    <div class="student-text-wrap">
                                        <div class="fw-bold text-dark lh-sm text-truncate notranslate" style="font-size:0.95rem;">${st.name}</div>
                                        <div class="text-muted notranslate" style="font-size:0.76rem;">${st.masked_mobile} &bull; Seat: <strong class="text-dark">${st.seat}</strong></div>
                                        <div class="text-info-emphasis fw-semibold shift-text"><i class="fa-solid fa-clock me-1"></i>${shiftLine}</div>
                                        ${timeNote}
                                    </div>
                                </div>
                                <div class="flex-shrink-0">
                                    ${badgeHtml}
                                </div>
                            </div>
                        </button>
                    `;
                }).join('');
            }

            window.punchStudent = function(studentId) {
                if (isPunching) return;
                isPunching = true;

                inputEl.blur();

                resultsEl.innerHTML =
                    '<div class="text-center text-primary fw-semibold py-3"><i class="fa-solid fa-spinner fa-spin me-1"></i> Recording attendance...</div>';

                fetch(`/library/attendance/kiosk/punch/${studentId}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        }
                    })
                    .then(async res => {
                        const data = await res.json();

                        if (res.ok && data.ok) {
                            const isCheckIn = data.action === 'check_in';
                            showPersistentAlert(
                                isCheckIn ? 'success' : 'primary',
                                isCheckIn ? 'Check-In Successful' : 'Check-Out Successful',
                                data.message
                            );
                        } else {
                            showPersistentAlert(
                                'danger',
                                'Shift Timing Alert',
                                data.message ||
                                'Check-in is not allowed outside your scheduled shift.'
                            );
                        }
                    })
                    .catch(() => {
                        showPersistentAlert('danger', 'Connection Error',
                            'Network error. Please try again.');
                    })
                    .finally(() => {
                        isPunching = false;
                    });
            };

            inputEl.addEventListener('input', triggerSearch);

            document.getElementById('btnClear').addEventListener('click', () => {
                clearKioskAlert(true);
            });

            // 3. Idle Video Screen
            const IDLE_TIME = 15000;
            const idleScreen = document.getElementById('idleScreen');
            const idleVideo = document.getElementById('idleVideo');
            let idleTimer = null;

            const mobileScreen = window.matchMedia('(max-width: 768px), (orientation: portrait)');

            function setIdleVideo() {
                const src = mobileScreen.matches ? idleVideo.dataset.mobile : idleVideo.dataset.laptop;
                if (idleVideo.getAttribute('src') !== src) {
                    idleVideo.src = src;
                }
            }

            setIdleVideo();

            mobileScreen.addEventListener('change', () => {
                setIdleVideo();
                if (idleScreen.classList.contains('active')) {
                    idleVideo.play().catch(() => {});
                }
            });

            function resetIdleTimer() {
                clearTimeout(idleTimer);
                idleTimer = setTimeout(showIdleScreen, IDLE_TIME);
            }

            function showIdleScreen() {
                if (isPunching || unlockModalEl.classList.contains('show')) {
                    resetIdleTimer();
                    return;
                }

                clearTimeout(searchTimer);
                inputEl.value = '';
                resultsEl.innerHTML = '';
                punchAlert.classList.add('d-none');
                punchAlert.innerHTML = '';
                inputEl.blur();

                idleScreen.classList.add('active');
                idleVideo.muted = true;
                idleVideo.currentTime = 0;
                idleVideo.play().catch(() => {});
            }

            function hideIdleScreen() {
                idleScreen.classList.remove('active');
                idleVideo.pause();
                resetIdleTimer();
                inputEl.focus();
            }

            idleScreen.addEventListener('click', hideIdleScreen);

            ['pointerdown', 'touchstart', 'keydown', 'input', 'scroll'].forEach(evt => {
                document.addEventListener(evt, resetIdleTimer, {
                    capture: true,
                    passive: true
                });
            });

            document.addEventListener('keydown', e => {
                if (idleScreen.classList.contains('active')) {
                    e.preventDefault();
                    hideIdleScreen();
                }
            });

            resetIdleTimer();

            // Admin Unlock Form
            const passwordSlot = document.getElementById('dynamicPasswordSlot');
            const unlockErrEl = document.getElementById('unlockError');
            const unlockSubmitBtn = document.getElementById('unlockSubmitBtn');

            function mountSecurePasswordField() {
                const randName = 'kiosk_verify_' + Math.random().toString(36).slice(2, 10);
                passwordSlot.innerHTML = `
                    <input type="text"
                           id="adminPasswordInput"
                           name="${randName}"
                           class="form-control rounded-3"
                           placeholder="Enter admin password"
                           autocomplete="off"
                           autocorrect="off"
                           autocapitalize="off"
                           spellcheck="false"
                           data-lpignore="true"
                           data-1p-ignore="true"
                           data-form-type="other"
                           readonly
                           required>
                `;

                const pwdInput = document.getElementById('adminPasswordInput');
                pwdInput.style.webkitTextSecurity = 'disc';

                setTimeout(() => {
                    pwdInput.removeAttribute('readonly');
                    pwdInput.focus();
                }, 80);
            }

            unlockModalEl.addEventListener('shown.bs.modal', () => {
                unlockErrEl.classList.add('d-none');
                mountSecurePasswordField();
            });

            unlockModalEl.addEventListener('hidden.bs.modal', () => {
                passwordSlot.innerHTML = '';
                unlockErrEl.classList.add('d-none');
                inputEl.focus();
                resetIdleTimer();
            });

            document.getElementById('unlockForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const pwdInput = document.getElementById('adminPasswordInput');
                const password = pwdInput ? pwdInput.value : '';
                if (!password) return;

                unlockErrEl.classList.add('d-none');
                unlockSubmitBtn.disabled = true;

                fetch('/library/attendance/kiosk/unlock', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            password
                        })
                    })
                    .then(async res => {
                        const data = await res.json();
                        if (res.ok && data.ok) {
                            passwordSlot.innerHTML = '';
                            window.location.href = data.redirect;
                        } else {
                            unlockErrEl.textContent = data.message || 'Invalid password';
                            unlockErrEl.classList.remove('d-none');
                            if (pwdInput) {
                                pwdInput.value = '';
                                pwdInput.focus();
                            }
                        }
                    })
                    .catch(() => {
                        unlockErrEl.textContent = 'Network error. Please try again.';
                        unlockErrEl.classList.remove('d-none');
                    })
                    .finally(() => {
                        unlockSubmitBtn.disabled = false;
                    });
            });
        });
    </script>

    @include('partials.form-submit-protection')
    @include('partials.google-translate')
</body>

</html>
