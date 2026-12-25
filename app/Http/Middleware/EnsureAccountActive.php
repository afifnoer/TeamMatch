<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    /**
     * Memastikan akun pengguna aktif dan sesi tidak kedaluwarsa akibat reset kata sandi (AUD-16).
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Akun Anda telah dinonaktifkan. Silakan hubungi pengelola platform.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 401);
            }

            return redirect()
                ->route('login')
                ->with('error', $message);
        }

        $authenticatedAt = $request->session()->get('auth.authenticated_at');

        if ($authenticatedAt !== null && $user->password_changed_at !== null) {
            $sessionStartedAt = Carbon::parse($authenticatedAt);

            if ($user->password_changed_at->greaterThan($sessionStartedAt)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = 'Kata sandi Anda telah diubah. Silakan masuk kembali dengan kata sandi baru.';

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 401);
                }

                return redirect()
                    ->route('login')
                    ->with('warning', $message);
            }
        }

        return $next($request);
    }
}
