<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotSuspended
{
    /**
     * Pastikan akun yang sedang login tidak dalam status dibekukan (is_suspended).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->is_suspended) {
            $user = Auth::user();
            $reason = $user->suspension_reason ? " Alasan: {$user->suspension_reason}." : '';
            $msg = "Akun Anda sedang dibekukan oleh admin.{$reason} Silakan hubungi admin untuk bantuan lebih lanjut.";

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'suspended' => true,
                    'message' => $msg,
                    'redirect' => route('login'),
                ], 403);
            }

            return redirect()->route('login')->with('error', $msg);
        }

        return $next($request);
    }
}
