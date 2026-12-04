<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AvailabilityStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'prodiOptions' => config('teammatch.prodi_options', []),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        /** @var User $user */
        $user = DB::transaction(function () use ($validated): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => UserRole::STUDENT,
                'is_active' => true,
            ]);

            StudentProfile::query()->create([
                'user_id' => $user->id,
                'nim' => $validated['nim'],
                'prodi' => $validated['prodi'],
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'profile_completion' => 0,
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('auth.authenticated_at', now()->format('Y-m-d H:i:s.uP'));

        return redirect()
            ->route('verification.notice')
            ->with('success', 'Akun berhasil dibuat! Silakan cek email Anda untuk memverifikasi akun.');
    }
}
