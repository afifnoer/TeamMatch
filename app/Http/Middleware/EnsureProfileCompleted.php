<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileCompleted
{
    /**
     * Memastikan kelengkapan profil mahasiswa mencapai ambang minimum (default 70%).
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isStudent()) {
            return $next($request);
        }

        $minCompletion = (int) config('teammatch.profile_completion_min', 70);
        $completion = (int) ($user->studentProfile?->profile_completion ?? 0);

        if ($completion < $minCompletion) {
            $targetRoute = Route::has('student.profile.edit')
                ? route('student.profile.edit')
                : route('student.dashboard');

            return redirect($targetRoute)
                ->with('warning', "Lengkapi profilmu hingga minimal {$minCompletion}% terlebih dahulu untuk melanjutkan.");
        }

        return $next($request);
    }
}
