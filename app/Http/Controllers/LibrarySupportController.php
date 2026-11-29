<?php

namespace App\Http\Controllers;

use App\Mail\LibraryNotificationMail;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class LibrarySupportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $library = $user->library;
        abort_unless($library, 403);

        $tickets = SupportTicket::where('library_id', $library->id)
            ->latest()
            ->paginate(10);

        return view('library.support', compact('library', 'tickets'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $library = $user->library;
        abort_unless($library, 403);

        $validated = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'priority' => ['required', 'in:low,normal,high'],
            'subject'  => ['required', 'string', 'max:191'],
            'message'  => ['required', 'string', 'max:2000'],
        ]);

        $ticket = SupportTicket::create([
            'ticket_no'  => 'TKT-' . strtoupper(Str::random(6)),
            'library_id' => $library->id,
            'user_id'    => $user->id,
            'category'   => $validated['category'],
            'priority'   => $validated['priority'],
            'subject'    => $validated['subject'],
            'message'    => $validated['message'],
            'status'     => 'open',
        ]);

        // 1. Send Alert Email to SaaS Super Admin
        $superAdminEmail = User::whereIn('role', ['super_admin', 'admin'])->value('email')
            ?? config('mail.from.address');

        if ($superAdminEmail) {
            try {
                Mail::to($superAdminEmail)->send(new LibraryNotificationMail([
                    'subject'        => "[{$ticket->ticket_no}] New Support Ticket ({$ticket->priority}) — {$library->library_name}",
                    'library_name'   => 'LMSP — SaaS Support Desk',
                    'recipient_name' => 'SaaS Super Admin',
                    'badge_text'     => 'NEW SUPPORT TICKET',
                    'badge_color'    => $ticket->priority === 'high' ? '#dc2626' : '#2563eb',
                    'intro_message'  => "{$library->library_name} ({$library->library_code}) has raised a new support ticket: \"{$ticket->subject}\"",
                    'details'        => [
                        'Ticket No'    => $ticket->ticket_no,
                        'Library'      => "{$library->library_name} ({$library->library_code})",
                        'Owner Email'  => $user->email,
                        'Category'     => $ticket->category,
                        'Priority'     => strtoupper($ticket->priority),
                        'Issue Detail' => $ticket->message,
                    ],
                    'footer_note'    => 'Open /rgsmadmin/support-tickets to respond to this library.',
                ]));
            } catch (\Throwable $e) {
                Log::warning('Super Admin ticket alert mail failed: ' . $e->getMessage());
            }
        }

        // 2. Send Acknowledgement Email to Library Owner
        if ($user->email) {
            try {
                Mail::to($user->email)->send(new LibraryNotificationMail([
                    'subject'        => "Support Ticket Received [{$ticket->ticket_no}] — LMSP",
                    'library_name'   => 'LMSP — Support Team',
                    'recipient_name' => $user->name,
                    'badge_text'     => 'TICKET RECEIVED',
                    'badge_color'    => '#0284c7',
                    'intro_message'  => "We have received your support request regarding \"{$ticket->subject}\". Our team will review and reply shortly.",
                    'details'        => [
                        'Ticket No' => $ticket->ticket_no,
                        'Category'  => $ticket->category,
                        'Priority'  => ucfirst($ticket->priority),
                        'Status'    => 'Open',
                    ],
                    'footer_note'    => 'You can also track replies anytime from Help & Support in your LMSP dashboard.',
                ]));
            } catch (\Throwable $e) {
                Log::warning('Library owner ticket confirmation mail failed: ' . $e->getMessage());
            }
        }

        return back()->with('success', "Support ticket {$ticket->ticket_no} submitted! Confirmation email sent.");
    }
}
