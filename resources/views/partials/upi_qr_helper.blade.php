@php
    $activeLib = $library ?? auth()->user()?->library;
    $activeLibId = $activeLib?->id ?? 'default';
    $activeLibName = $activeLib?->library_name ?? 'Library Fee';
@endphp

<div class="modal fade" id="feeUpiQrModal" tabindex="-1" aria-hidden="true" style="z-index: 1065;">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom py-2.5 px-3">
                <div>
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fa-solid fa-qrcode text-primary me-1"></i> Scan & Pay Fee
                    </h6>
                    <small class="text-muted" id="qrStudentLabel">Student Fee Payment</small>
                </div>
                <button type="button" class="btn-close" id="qrModalCloseX" aria-label="Close"></button>
            </div>

            <div class="modal-body text-center p-3">
                <div class="bg-primary bg-opacity-10 border border-primary border-opacity-25 rounded-3 py-2 px-3 mb-3">
                    <div class="text-muted" style="font-size: 11px;">AMOUNT TO PAY</div>
                    <div class="fs-3 fw-bold text-primary" id="qrAmountDisplay">₹0</div>
                </div>

                {{-- QR Code Box --}}
                <div class="bg-white border rounded-4 p-2 d-inline-block shadow-sm mb-2">
                    <img id="feeQrImage" src="" alt="UPI QR Code" width="195" height="195"
                        class="rounded-2">
                </div>

                <div class="small fw-bold font-monospace text-dark mt-1" id="qrUpiIdDisplay">—</div>
                <div class="text-muted" style="font-size: 11px;">Scan with GPay, PhonePe, Paytm, or any UPI App</div>

                <div class="d-flex gap-2 mt-3">
                    <button type="button" class="btn btn-success btn-sm w-100 rounded-3 fw-semibold"
                        id="shareFeeQrBtn">
                        <i class="fa-solid fa-share-nodes me-1"></i> Share Payment Link
                    </button>
                </div>
            </div>

            <div class="modal-footer border-top p-2">
                <button type="button" class="btn btn-primary w-100 rounded-3 fw-semibold" id="qrDoneBtn">
                    <i class="fa-solid fa-check-circle me-1"></i> Done
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const STORAGE_KEY = @json('lmsp_saved_library_upi_id_' . $activeLibId);
        const libraryName = @json($activeLibName);
        const savedUpi = localStorage.getItem(STORAGE_KEY) || '';

        const qrModalEl = document.getElementById('feeUpiQrModal');
        const qrModal = new bootstrap.Modal(qrModalEl, {
            backdrop: 'static'
        });
        let activeFeeModalEl = null;
        let currentShareText = '';
        let currentUpiUri = '';

        document.querySelectorAll('select[name="payment_method"]').forEach(function(selectEl) {
            const form = selectEl.closest('form');
            if (!form) return;

            // Inject Editable UPI ID + Generate QR UI
            const upiWrapper = document.createElement('div');
            upiWrapper.className = 'upi-qr-box bg-light border rounded-3 p-2.5 mb-3 d-none';
            upiWrapper.innerHTML = `
                <label class="form-label small fw-semibold mb-1 text-dark">
                    <i class="fa-solid fa-mobile-screen-button text-primary me-1"></i> Library UPI ID (Editable)
                </label>
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control saved-upi-input font-monospace"
                           placeholder="e.g., yourname@okicici"
                           value="${savedUpi}">
                    <button type="button" class="btn btn-primary fw-semibold generate-fee-qr-btn">
                        <i class="fa-solid fa-qrcode me-1"></i> Generate QR
                    </button>
                </div>
                <div class="form-text" style="font-size: 11px;">
                    Your UPI ID is saved automatically for this library. Enter amount and click Generate QR.
                </div>
            `;

            const parentRow = selectEl.closest('.row') || selectEl.closest('.mb-3') || selectEl
                .parentElement;
            parentRow.insertAdjacentElement('afterend', upiWrapper);

            const upiInput = upiWrapper.querySelector('.saved-upi-input');
            const genBtn = upiWrapper.querySelector('.generate-fee-qr-btn');

            function toggleUpiBox() {
                if (selectEl.value === 'upi') {
                    upiWrapper.classList.remove('d-none');
                    const latest = localStorage.getItem(STORAGE_KEY);
                    if (latest && !upiInput.value) {
                        upiInput.value = latest;
                    }
                } else {
                    upiWrapper.classList.add('d-none');
                }
            }

            selectEl.addEventListener('change', toggleUpiBox);
            toggleUpiBox();

            upiInput.addEventListener('input', function() {
                const val = this.value.trim();
                localStorage.setItem(STORAGE_KEY, val);
                document.querySelectorAll('.saved-upi-input').forEach(inp => {
                    if (inp !== this) inp.value = val;
                });
            });

            // Generate QR button handler
            genBtn.addEventListener('click', function() {
                const upiId = upiInput.value.trim();
                const amountInput = form.querySelector('input[name="amount"]');
                const amount = parseFloat(amountInput ? amountInput.value : 0);

                if (!upiId || !upiId.includes('@')) {
                    upiInput.focus();
                    alert('Please enter a valid UPI ID (e.g., 9876543210@ptyes).');
                    return;
                }

                if (!amount || amount <= 0) {
                    if (amountInput) amountInput.focus();
                    alert('Please enter a valid fee amount first.');
                    return;
                }

                localStorage.setItem(STORAGE_KEY, upiId);

                activeFeeModalEl = form.closest('.modal');
                const modalTitle = activeFeeModalEl ?
                    (activeFeeModalEl.querySelector('.modal-title')?.innerText?.trim() ||
                        'Student Fee') :
                    'Student Fee';

                currentUpiUri =
                    `upi://pay?pa=${encodeURIComponent(upiId)}&pn=${encodeURIComponent(libraryName)}&am=${amount.toFixed(2)}&cu=INR&tn=${encodeURIComponent('Library Fee')}`;
                const qrApiUrl =
                    `https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=6&data=${encodeURIComponent(currentUpiUri)}`;

                document.getElementById('qrStudentLabel').innerText = modalTitle;
                document.getElementById('qrAmountDisplay').innerText = '₹' + amount
                    .toLocaleString('en-IN', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 2
                    });
                document.getElementById('qrUpiIdDisplay').innerText = upiId;
                document.getElementById('feeQrImage').src = qrApiUrl;

                currentShareText =
                    `Pay ₹${amount} for ${libraryName} via UPI ID: ${upiId}\nTap to Pay: ${currentUpiUri}`;

                qrModal.show();
            });
        });

        function closeQrOnly() {
            qrModal.hide();
            setTimeout(() => {
                if (activeFeeModalEl && activeFeeModalEl.classList.contains('show')) {
                    document.body.classList.add('modal-open');
                    const refInput = activeFeeModalEl.querySelector('input[name="reference_number"]');
                    if (refInput) refInput.focus();
                }
            }, 200);
        }

        document.getElementById('qrDoneBtn').addEventListener('click', closeQrOnly);
        document.getElementById('qrModalCloseX').addEventListener('click', closeQrOnly);

        // Share payment link (Mobile Share Sheet + WhatsApp fallback)
        document.getElementById('shareFeeQrBtn').addEventListener('click', async function() {
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: 'Library Fee UPI Payment',
                        text: currentShareText,
                    });
                    return;
                } catch (e) {
                    // Share cancelled by user
                }
            }
            window.open('https://wa.me/?text=' + encodeURIComponent(currentShareText), '_blank',
                'noopener');
        });
    });
</script>
