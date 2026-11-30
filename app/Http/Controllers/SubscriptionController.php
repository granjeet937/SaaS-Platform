<?php

namespace App\Models;

namespace App\Http\Controllers;

use App\Mail\LibraryNotificationMail;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $library = $request->user()->library;
        abort_unless($library, 403);

        $activeSub = $library->activeSubscription()->with('plan')->first();
        $plans = Plan::orderBy('price')->get();
        $history = Subscription::where('library_id', $library->id)
            ->with('plan')
            ->latest()
            ->paginate(10);

        return view('library.subscription', compact('library', 'activeSub', 'plans', 'history'));
    }

    public function requestRenewal(Request $request)
    {
        $user = $request->user();
        $library = $user->library;
        abort_unless($library, 403);

        $data = $request->validate([
            'plan_id'        => ['required', 'exists:plans,id'],
            'transaction_id' => ['required', 'string', 'max:100'],
        ]);
        // Duplicate pending request check
        $alreadyPending = Subscription::where('library_id', $library->id)
            ->where('payment_status', 'pending')
            ->exists();

        if ($alreadyPending) {
            return back()->with('error', 'You already have a pending renewal verification request. Please wait for approval.');
        }

        $plan = Plan::findOrFail($data['plan_id']);
        $activeSub = $library->activeSubscription()->first();
        if ((float) $plan->price <= 0 || str_contains(strtolower($plan->name), 'trial')) {
            return back()->with('error', 'Free Trial plan cannot be renewed manually. Please select a paid plan.');
        }
        // Agar current plan abhi active hai to uske end_date ke agle din se naya plan shuru karein
        $startDate = ($activeSub && $activeSub->end_date->gte(today()))
            ? $activeSub->end_date->copy()->addDay()
            : today();

        $endDate = $startDate->copy()->addDays((int) $plan->duration_days);

        $sub = Subscription::create([
            'library_id'     => $library->id,
            'plan_id'        => $plan->id,
            'start_date'     => $startDate->toDateString(),
            'end_date'       => $endDate->toDateString(),
            'status'         => 'pending',
            'payment_status' => 'pending',
            'transaction_id' => trim($data['transaction_id']),
        ]);

        // Super Admin ko Email Alert bhejein
        $superAdminEmail = User::whereIn('role', ['super_admin', 'admin'])->value('email')
            ?? config('mail.from.address');

        if ($superAdminEmail) {
            try {
                Mail::to($superAdminEmail)->send(new LibraryNotificationMail([
                    'subject'        => "Subscription Renewal Request — {$library->library_name}",
                    'library_name'   => 'LMSP — Billing Desk',
                    'recipient_name' => 'SaaS Super Admin',
                    'badge_text'     => 'RENEWAL REQUEST',
                    'badge_color'    => '#2563eb',
                    'intro_message'  => "{$library->library_name} ({$library->library_code}) has submitted a plan renewal payment for verification.",
                    'details'        => [
                        'Library'        => "{$library->library_name} ({$library->library_code})",
                        'Requested Plan' => "{$plan->name} (₹" . number_format($plan->price, 0) . ")",
                        'Validity'       => "{$startDate->format('d M Y')} to {$endDate->format('d M Y')}",
                        'Transaction ID' => $sub->transaction_id,
                    ],
                    'footer_note'    => 'Go to /rgsmadmin/subscriptions and click "Mark Paid" to activate this plan.',
                ]));
            } catch (\Throwable $e) {
                Log::warning('Renewal request admin mail failed: ' . $e->getMessage());
            }
        }

        return back()->with('success', 'Renewal request submitted! Your plan will be activated once payment is verified.');
    }
}
