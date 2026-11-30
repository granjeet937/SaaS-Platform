<?php

namespace App\Http\Controllers;

use App\Mail\LibraryNotificationMail;
use App\Models\Library;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\User;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use App\Models\Plan;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function showRegister()
    {
        if (Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin'])) {
            return redirect('/rgsmadmin/dashboard');
        }

        return view('rgsmadmin.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'setup_key' => ['required', 'string'],
            'name'      => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone'     => ['required', 'digits:10', 'unique:users,phone'],
            'password'  => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $expectedKey = env('RGSM_ADMIN_SETUP_KEY');

        if (empty($expectedKey) || !hash_equals($expectedKey, $validated['setup_key'])) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation', 'setup_key']))
                ->with('error', 'Invalid Secret Setup Key. Registration denied.');
        }

        $admin = User::create([
            'library_id' => null,
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'phone'      => $validated['phone'],
            'password'   => Hash::make($validated['password']),
            'role'       => 'super_admin',
        ]);

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect('/rgsmadmin/dashboard')->with('success', 'Super Admin account created successfully!');
    }
    public function showLogin()
    {
        if (Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin'])) {
            return redirect('/rgsmadmin/dashboard');
        }
        return view('rgsmadmin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->with('error', 'Invalid admin credentials.');
        }

        $request->session()->regenerate();
        $user = Auth::user();

        if (!in_array($user->role, ['super_admin', 'admin'])) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->with('error', 'Access denied. SaaS Super Admin privileges required.');
        }

        return redirect('/rgsmadmin/dashboard')->with('success', 'Welcome back, SaaS Admin!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/rgsmadmin')->with('success', 'Logged out successfully.');
    }

    public function dashboard(Request $request)
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin']), 403);

        $statusFilter = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = Library::with(['users' => fn($q) => $q->where('role', 'library_admin'), 'activeSubscription.plan'])
            ->withCount('students')
            ->latest();

        if (in_array($statusFilter, ['pending', 'active', 'suspended'])) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('library_name', 'like', "%{$search}%")
                    ->orWhere('library_code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $libraries = $query->paginate(15);

        $stats = [
            'totalLibraries'      => Library::count(),
            'activeLibraries'     => Library::where('status', 'active')->count(),
            'pendingLibraries'    => Library::where('status', 'pending')->count(),
            'totalStudents'       => Student::count(),
            'activeSubscriptions' => Subscription::where('status', 'active')->count(),
            'saasRevenue'         => (float) Subscription::where('payment_status', 'paid')
                ->join('plans', 'subscriptions.plan_id', '=', 'plans.id')
                ->sum('plans.price'),
        ];

        return view('rgsmadmin.dashboard', compact('libraries', 'stats', 'statusFilter', 'search'));
    }

    public function approveLibrary(int $id)
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin']), 403);

        $library = Library::findOrFail($id);
        $library->update(['status' => 'active']);

        $owner = User::where('library_id', $library->id)
            ->where('role', 'library_admin')
            ->first();

        if ($owner && $owner->email) {
            try {
                Mail::to($owner->email)->send(new LibraryNotificationMail([
                    'subject'        => "Library Approved & Activated — {$library->library_name}",
                    'library_name'   => 'LMSP — Library Management SaaS Platform',
                    'recipient_name' => $owner->name,
                    'badge_text'     => 'ACCOUNT APPROVED',
                    'badge_color'    => '#16a34a',
                    'intro_message'  => "Great news! Your study library {$library->library_name} has been approved and is now live on LMSP.",
                    'details'        => [
                        'Library Code' => $library->library_code,
                        'Library Name' => $library->library_name,
                        'Login Email'  => $owner->email,
                        'Login URL'    => url('/library-login'),
                        'Status'       => 'Active',
                    ],
                    'footer_note'    => 'Log in now to configure your shifts, seat sections, and student admissions.',
                ]));
            } catch (\Throwable $e) {
                Log::warning('Library approval mail failed: ' . $e->getMessage());
            }
        }

        return redirect()->back()->with('success', "{$library->library_name} approved and activation email sent!");
    }

    public function suspendLibrary(int $id)
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin']), 403);

        $library = Library::findOrFail($id);
        $library->update(['status' => 'suspended']);

        return redirect()->back()->with('success', "{$library->library_name} has been suspended.");
    }
    /* ================= PRICING PLANS CMS ================= */

    public function plans()
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin']), 403);

        $plans = Plan::orderBy('price')->get();
        return view('rgsmadmin.plans', compact('plans'));
    }

    public function storePlan(Request $request)
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin']), 403);

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:100'],
            'price'          => ['required', 'numeric', 'min:0'],
            'duration_days'  => ['required', 'integer', 'min:1'],
            'duration_label' => ['required', 'string', 'max:50'],
            'features_text'  => ['required', 'string'],
            'is_popular'     => ['nullable', 'boolean'],
        ]);

        $features = array_values(array_filter(array_map('trim', explode("\n", $data['features_text']))));

        if ($request->boolean('is_popular')) {
            Plan::query()->update(['is_popular' => false]);
        }

        Plan::create([
            'name'           => $data['name'],
            'slug'           => Str::slug($data['name']) . '-' . Str::random(4),
            'price'          => $data['price'],
            'duration_days'  => $data['duration_days'],
            'duration_label' => $data['duration_label'],
            'features'       => $features,
            'is_popular'     => $request->boolean('is_popular'),
        ]);

        return back()->with('success', 'New pricing plan created successfully.');
    }

    public function updatePlan(Request $request, int $id)
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin']), 403);

        $plan = Plan::findOrFail($id);

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:100'],
            'price'          => ['required', 'numeric', 'min:0'],
            'duration_days'  => ['required', 'integer', 'min:1'],
            'duration_label' => ['required', 'string', 'max:50'],
            'features_text'  => ['required', 'string'],
            'is_popular'     => ['nullable', 'boolean'],
        ]);

        $features = array_values(array_filter(array_map('trim', explode("\n", $data['features_text']))));

        if ($request->boolean('is_popular')) {
            Plan::where('id', '!=', $plan->id)->update(['is_popular' => false]);
        }

        $plan->update([
            'name'           => $data['name'],
            'price'          => $data['price'],
            'duration_days'  => $data['duration_days'],
            'duration_label' => $data['duration_label'],
            'features'       => $features,
            'is_popular'     => $request->boolean('is_popular'),
        ]);

        return back()->with('success', "{$plan->name} updated successfully.");
    }

    public function deletePlan(int $id)
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin']), 403);

        $plan = Plan::findOrFail($id);

        if (Subscription::where('plan_id', $plan->id)->exists()) {
            return back()->with('error', 'Cannot delete this plan because libraries are subscribed to it.');
        }

        $plan->delete();
        return back()->with('success', 'Plan deleted.');
    }

    /* ================= SUBSCRIPTIONS MANAGEMENT ================= */

    public function subscriptions(Request $request)
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin']), 403);
        Subscription::where('status', 'active')
            ->whereDate('end_date', '<', today())
            ->update(['status' => 'expired']);
        $status = $request->query('status', 'all');

        $query = Subscription::with(['library', 'plan'])->latest();

        if ($status === 'active') {
            $query->where('status', 'active')
                ->whereDate('start_date', '<=', today())
                ->whereDate('end_date', '>=', today());
        } elseif ($status === 'pending') {
            $query->where('payment_status', 'pending');
        } elseif ($status === 'expired') {
            $query->where(function ($q) {
                $q->where('status', 'expired')
                    ->orWhereDate('end_date', '<', today());
            });
        } elseif ($status === 'unpaid') {
            $query->where('payment_status', '!=', 'paid');
        }

        $subscriptions = $query->paginate(15);
        $libraries = Library::orderBy('library_name')->get(['id', 'library_name', 'library_code']);
        $plans = Plan::orderBy('price')->get();

        return view('rgsmadmin.subscriptions', compact('subscriptions', 'libraries', 'plans', 'status'));
    }

    public function assignSubscription(Request $request)
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin']), 403);

        $data = $request->validate([
            'library_id'     => ['required', 'exists:libraries,id'],
            'plan_id'        => ['required', 'exists:plans,id'],
            'start_date'     => ['required', 'date'],
            'payment_status' => ['required', 'in:paid,pending'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
        ]);

        $plan = Plan::findOrFail($data['plan_id']);
        $startDate = \Carbon\Carbon::parse($data['start_date']);
        $endDate = $startDate->copy()->addDays((int) $plan->duration_days);

        // Purane active subscriptions ko expire karein
        Subscription::where('library_id', $data['library_id'])
            ->where('status', 'active')
            ->update(['status' => 'expired']);

        $txnId = !empty(trim((string) ($data['transaction_id'] ?? '')))
            ? trim($data['transaction_id'])
            : ('ADM-' . strtoupper(Str::random(8)));

        Subscription::create([
            'library_id'     => $data['library_id'],
            'plan_id'        => $plan->id,
            'start_date'     => $startDate->toDateString(),
            'end_date'       => $endDate->toDateString(),
            'status'         => 'active',
            'payment_status' => $data['payment_status'],
            'transaction_id' => $txnId,
        ]);

        // Library ko active status par ensure karein
        Library::where('id', $data['library_id'])->update(['status' => 'active']);

        return back()->with('success', 'Subscription assigned & activated successfully!');
    }

    public function markSubscriptionPaid(int $id)
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['super_admin', 'admin']), 403);

        $sub = Subscription::with(['library.user', 'plan'])->findOrFail($id);

        // Sirf wahi purane subscriptions expire karein jinki end_date naye plan ke start_date se pehle khatam ho chuki hai
        Subscription::where('library_id', $sub->library_id)
            ->where('id', '!=', $sub->id)
            ->where('status', 'active')
            ->whereDate('end_date', '<', $sub->start_date)
            ->update(['status' => 'expired']);

        $sub->update([
            'payment_status' => 'paid',
            'status'         => 'active',
        ]);

        // Library active ensure karein
        if ($sub->library && $sub->library->status !== 'active') {
            $sub->library->update(['status' => 'active']);
        }

        // Library Owner ko Activation Confirmation Email bhejein
        $owner = $sub->library?->user;
        if ($owner && $owner->email) {
            try {
                \Illuminate\Support\Facades\Mail::to($owner->email)->send(new \App\Mail\LibraryNotificationMail([
                    'subject'        => "Subscription Activated ({$sub->plan?->name}) — LMSP",
                    'library_name'   => 'LMSP — Billing Team',
                    'recipient_name' => $owner->name,
                    'badge_text'     => 'PLAN ACTIVATED',
                    'badge_color'    => '#16a34a',
                    'intro_message'  => "Your payment has been verified and your {$sub->plan?->name} subscription for {$sub->library->library_name} is now active.",
                    'details'        => [
                        'Plan'           => $sub->plan?->name ?? 'Standard Plan',
                        'Amount Paid'    => '₹' . number_format((float) ($sub->plan?->price ?? 0), 0),
                        'Valid From'     => $sub->start_date?->format('d M Y'),
                        'Valid Till'     => $sub->end_date?->format('d M Y'),
                        'Transaction ID' => $sub->transaction_id ?? 'N/A',
                    ],
                    'footer_note'    => 'Thank you for choosing LMSP.',
                ]));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Subscription activation mail failed: ' . $e->getMessage());
            }
        }

        return back()->with('success', 'Subscription marked as Paid & Active.');
    }
    public function supportTickets(Request $request)
    {
        $status = $request->query('status', 'open');

        $query = SupportTicket::with(['library', 'user'])->latest();

        if (in_array($status, ['open', 'in_progress', 'resolved'])) {
            $query->where('status', $status);
        }

        $tickets = $query->paginate(15);

        return view('rgsmadmin.support_tickets', compact('tickets', 'status'));
    }

    public function replySupportTicket(Request $request, int $id)
    {
        $ticket = SupportTicket::with(['library', 'user'])->findOrFail($id);

        $data = $request->validate([
            'status'      => ['required', 'in:open,in_progress,resolved'],
            'admin_reply' => ['required', 'string', 'max:2500'],
        ]);

        $ticket->update([
            'status'      => $data['status'],
            'admin_reply' => $data['admin_reply'],
            'resolved_at' => $data['status'] === 'resolved' ? now() : $ticket->resolved_at,
        ]);

        // Send Reply Email to Library Owner
        if ($ticket->user && $ticket->user->email) {
            try {
                Mail::to($ticket->user->email)->send(new LibraryNotificationMail([
                    'subject'        => "Update on Support Ticket [{$ticket->ticket_no}] — LMSP",
                    'library_name'   => 'LMSP — Support Team',
                    'recipient_name' => $ticket->user->name,
                    'badge_text'     => strtoupper(str_replace('_', ' ', $data['status'])),
                    'badge_color'    => $data['status'] === 'resolved' ? '#16a34a' : '#2563eb',
                    'intro_message'  => "LMSP Support has responded to your ticket \"{$ticket->subject}\".",
                    'details'        => [
                        'Ticket No'      => $ticket->ticket_no,
                        'Library'        => $ticket->library?->library_name ?? 'N/A',
                        'Status'         => ucfirst(str_replace('_', ' ', $data['status'])),
                        'Support Reply'  => $data['admin_reply'],
                    ],
                    'footer_note'    => 'Log in to your LMSP dashboard under Help & Support to view full ticket history.',
                ]));
            } catch (\Throwable $e) {
                Log::warning('Ticket reply mail failed: ' . $e->getMessage());
            }
        }

        return back()->with('success', "Reply saved and emailed to {$ticket->user?->email}!");
    }
}
