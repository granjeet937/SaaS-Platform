<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user || $user->role !== 'library_admin' || !$user->library) {
            return redirect('/library-login');
        }

        if ($request->is('library/subscription*') || $request->is('library/support*') || $request->is('library-logout')) {
            return $next($request);
        }

        $activeSub = $user->library->activeSubscription()->first();

        if (!$activeSub) {
            return redirect()->route('library.subscription')
                ->with('error', 'Your library subscription has expired or is inactive. Please renew your plan to continue.');
        }

        return $next($request);
    }
}
