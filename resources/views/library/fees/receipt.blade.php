@php
    $payDate = $payment->payment_date
        ? \Carbon\Carbon::parse($payment->payment_date)->startOfDay()
        : now()->startOfDay();

    $paidAmount = (float) $payment->amount;

    // 1. Controller se exact cycle mile to wahi use karein
    if (!empty($cycleStart) && !empty($cycleEnd)) {
        $cycleStart = \Carbon\Carbon::parse($cycleStart)->startOfDay();
        $cycleEnd = \Carbon\Carbon::parse($cycleEnd)->startOfDay();
    } elseif ($student && $student->admission_date) {
        $admission = \Carbon\Carbon::parse($student->admission_date)->startOfDay();
        $daysPassed = max(0, $admission->diffInDays($payDate, false));
        $currentCycleIndex = (int) floor($daysPassed / 30);

        // Monthly fee nikaalein (agar column naam alag ho to $totalDue se fallback)
        $monthlyFee = (float) ($student->monthly_fee ?? ($student->fee_amount ?? 0));
        if ($monthlyFee <= 0 && isset($totalDue) && (float) $totalDue > 0) {
            $monthlyFee = (float) $totalDue / ($currentCycleIndex + 1);
        }

        $paidBeforeThis = isset($totalPaid) ? max(0, (float) $totalPaid - $paidAmount) : 0;
        $dueBeforeCurrentCycle = $currentCycleIndex * $monthlyFee;

        $previousCyclePending = max(0, $dueBeforeCurrentCycle - $paidBeforeThis);
        if ($currentCycleIndex > 0 && $previousCyclePending > 0 && $paidAmount <= $previousCyclePending) {
            $targetIndex = $currentCycleIndex - 1;
        } else {
            $targetIndex = $currentCycleIndex;
        }

        $cycleStart = $admission->copy()->addDays($targetIndex * 30);
        $cycleEnd = $cycleStart->copy()->addDays(29); // e.g., 27 Nov – 26 Dec (30 days)
    } else {
        $cycleStart = $payDate->copy()->startOfMonth();
        $cycleEnd = $payDate->copy()->endOfMonth();
    }

    $cycleRange = $cycleStart->format('d M Y') . ' – ' . $cycleEnd->format('d M Y');
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Receipt #RCPT-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .receipt-box {
            max-width: 720px;
            margin: 18px auto 30px;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.06);
        }

        .receipt-header {
            border-bottom: 2px dashed #dee2e6;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        .receipt-footer {
            border-top: 2px dashed #dee2e6;
            padding-top: 16px;
            margin-top: 22px;
        }

        @media (max-width: 575.98px) {
            .receipt-box {
                padding: 18px 14px;
                margin: 12px auto 24px;
                border-radius: 10px;
            }

            .receipt-table {
                font-size: 0.85rem;
            }

            .amount-col {
                width: 115px !important;
            }
        }

        @media print {
            body {
                background: #fff;
            }

            .no-print {
                display: none !important;
            }

            .receipt-box {
                box-shadow: none;
                border: 1px solid #000;
                margin: 0;
                max-width: 100%;
                padding: 24px;
            }
        }
    </style>
</head>

<body>

    <div class="container px-2 px-sm-3">
        {{-- Action Bar (Hidden in Print) --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mx-auto mt-3 no-print"
            style="max-width: 720px;">
            @if (request()->routeIs('payments.public-receipt'))
                <span class="text-muted small fw-semibold">
                    <i class="fa-solid fa-shield-check text-success me-1"></i> Verified Digital Receipt
                </span>
            @else
                <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back
                </a>
            @endif

            <button onclick="window.print()" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-print me-1"></i> Print / Save PDF
            </button>
        </div>

        {{-- Printable Receipt --}}
        <div class="receipt-box">
            <div class="receipt-header d-flex flex-column flex-sm-row justify-content-between align-items-start gap-3">
                <div>
                    <h4 class="fw-bold mb-1 text-primary">{{ $library->library_name ?? 'Study Library' }}</h4>
                    @if (!empty($library->address))
                        <div class="text-muted small">{{ $library->address }}</div>
                    @endif
                    @if (!empty($library->phone))
                        <div class="text-muted small">Phone: {{ $library->phone }}</div>
                    @endif
                </div>
                <div class="text-start text-sm-end flex-shrink-0">
                    <span
                        class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 text-uppercase">
                        Payment Receipt
                    </span>
                    <div class="fw-bold mt-2 small">Receipt #: RCPT-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}
                    </div>
                    <div class="text-muted small">
                        Date: {{ $payDate->format('d M Y') }}
                    </div>
                </div>
            </div>

            {{-- Student Details --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6">
                    <div class="text-muted small">Received From</div>
                    <div class="fw-bold fs-6">{{ $student->name ?? 'N/A' }}</div>
                    <div class="small text-muted">Code: <strong>{{ $student->student_code ?? '—' }}</strong></div>
                    <div class="small text-muted">Mobile: {{ $student->mobile ?? '—' }}</div>
                </div>
                <div class="col-12 col-sm-6 text-start text-sm-end">
                    <div class="text-muted small">Seat & Admission</div>
                    <div class="fw-semibold">
                        Seat: {{ $student && $student->seat ? $student->seat->seat_number : 'Not Assigned' }}
                        @if ($student && $student->seat && $student->seat->section)
                            ({{ $student->seat->section }})
                        @endif
                    </div>
                    <div class="small text-muted">
                        Admission:
                        {{ $student && $student->admission_date ? $student->admission_date->format('d M Y') : '—' }}
                    </div>
                    <div class="small text-muted">
                        Fee Cycle:
                        <strong class="text-dark">{{ $cycleRange }}</strong>
                    </div>
                    <div class="small text-muted text-uppercase">
                        Mode: <strong>{{ str_replace('_', ' ', $payment->payment_method) }}</strong>
                    </div>
                </div>
            </div>

            {{-- Payment Breakdown Table --}}
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-3 receipt-table">
                    <thead class="table-light">
                        <tr>
                            <th>Description</th>
                            <th class="text-end amount-col" style="width: 170px;">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div class="fw-semibold">Library Fee Payment</div>
                                <div class="small text-muted">
                                    Cycle: {{ $cycleRange }}
                                </div>
                                @if ($payment->reference_number)
                                    <div class="small text-muted">Ref / UTR: {{ $payment->reference_number }}</div>
                                @endif
                                @if ($payment->notes)
                                    <div class="small text-muted">Notes: {{ $payment->notes }}</div>
                                @endif
                            </td>
                            <td class="text-end fw-bold fs-6 text-success text-nowrap">
                                ₹{{ number_format((float) $payment->amount, 2) }}
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th class="text-end">Remaining Balance</th>
                            <td
                                class="text-end fw-bold text-nowrap {{ $remainingBalance > 0 ? 'text-danger' : 'text-success' }}">
                                ₹{{ number_format($remainingBalance, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div
                class="receipt-footer d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-end gap-3">
                <div class="small text-muted">
                    <div>Status: <strong class="text-success text-uppercase">{{ $payment->payment_status }}</strong>
                    </div>
                    <div>This is a computer-generated receipt.</div>
                </div>
                <div class="text-start text-sm-end w-100 w-sm-auto" style="max-width: 220px;">
                    <div style="height: 28px;"></div>
                    <div class="small fw-semibold border-top pt-1 px-2 text-center text-sm-end">Authorized Signatory
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>

</html>
