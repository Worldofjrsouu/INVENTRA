<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        if (Auth::user()->role !== 'admin') {
            if (Auth::user()->role === 'staff') {
                return redirect()->route('staff.dashboard');
            }
            if (Auth::user()->role === 'procurement') {
                return redirect()->route('procurement.dashboard');
            }
            abort(403, 'Access denied. Admin privileges required.');
        }

        if ((Auth::user()->status ?? 'active') === 'inactive') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/login')->withErrors(['email' => 'Your administrator account has been deactivated. Please contact support.']);
        }

        return $next($request);
    }
}
