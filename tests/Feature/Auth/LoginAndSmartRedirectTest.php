<?php

namespace Tests\Feature\Auth;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginAndSmartRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_login_with_session_regeneration_and_logout(): void
    {
        $user = User::factory()->student()->create([
            'email' => 'andi@teammatch.ac.id',
            'password' => Hash::make('Password123'),
            'is_active' => true,
        ]);
        StudentProfile::factory()->create(['user_id' => $user->id]);

        $this->get(route('login'))->assertOk();
        $initialSessionId = session()->getId();

        $response = $this->post(route('login.store'), [
            'email' => 'ANDI@teammatch.ac.id',
            'password' => 'Password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($initialSessionId, session()->getId());
        $this->assertNotNull(session('auth.authenticated_at'));

        // Logout menghapus sesi dan mengarahkan ke Landing Page
        $this->post(route('logout'))
            ->assertRedirect(route('landing'))
            ->assertSessionHas('info');
        $this->assertGuest();
    }

    public function test_login_fails_with_invalid_credentials_and_triggers_auth_rate_limit(): void
    {
        User::factory()->student()->create([
            'email' => 'ratelimit@teammatch.ac.id',
            'password' => Hash::make('CorrectPass123'),
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.store'), [
                    'email' => 'ratelimit@teammatch.ac.id',
                    'password' => 'WrongPass123',
                ])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors(['email']);
        }

        // SR-09: percobaan ke-6 dalam 1 menit mengembalikan 429 Too Many Requests
        $this->post(route('login.store'), [
            'email' => 'ratelimit@teammatch.ac.id',
            'password' => 'WrongPass123',
        ])->assertTooManyRequests();
    }

    public function test_suggest_rate_limiter_enforces_60_requests_per_minute(): void
    {
        Route::middleware(['web', 'throttle:suggest'])->get('/_test/suggest', fn () => response()->json(['ok' => true]));

        for ($i = 1; $i <= 60; $i++) {
            $this->get('/_test/suggest')->assertOk();
        }

        $this->get('/_test/suggest')->assertTooManyRequests();
    }

    public function test_inactive_account_is_rejected_on_login_and_force_logged_out_by_active_middleware(): void
    {
        $inactiveUser = User::factory()->student()->inactive()->create([
            'email' => 'blocked@teammatch.ac.id',
            'password' => Hash::make('Password123'),
        ]);

        // Ditolak saat login
        $this->post(route('login.store'), [
            'email' => 'blocked@teammatch.ac.id',
            'password' => 'Password123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();

        // Jika sebelumnya sudah punya sesi aktif lalu diblokir oleh Admin, middleware `active` logout paksa
        $user = User::factory()->student()->create(['is_active' => true]);
        $this->actingAs($user);

        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_smart_redirect_sends_guest_from_competition_to_login_and_back_after_login(): void
    {
        $user = User::factory()->student()->create([
            'email' => 'smart@teammatch.ac.id',
            'password' => Hash::make('Password123'),
            'is_active' => true,
        ]);
        StudentProfile::factory()->create(['user_id' => $user->id]);

        $competitionUrl = route('competitions.show', ['competition' => 99]);

        // BR-27 & AC-01.3: tamu klik detail lomba -> redirect ke login dengan flash info kontekstual
        $this->get($competitionUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', $competitionUrl)
            ->assertSessionHas('info', 'Silakan masuk terlebih dahulu untuk melihat detail lomba dan daftar tim yang tersedia.');

        // Halaman login menampilkan pesan konteks Smart Redirect
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Silakan masuk terlebih dahulu untuk melihat detail lomba dan daftar tim yang tersedia.');

        // Setelah login berhasil, langsung diarahkan ke detail lomba tujuan
        $this->post(route('login.store'), [
            'email' => 'smart@teammatch.ac.id',
            'password' => 'Password123',
        ])->assertRedirect($competitionUrl);

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_and_register_render_framed_split_card_without_extra_stat_boxes(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke TeamMatch')
            ->assertSee('Kolaborasi lebih mudah, prestasi kompetisi lebih tinggi.')
            ->assertSee('Platform Lomba Kampus')
            ->assertDontSee('Smart Match')
            ->assertDontSee('Real-Time');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Daftar Akun Mahasiswa')
            ->assertSee('Bangun tim kompetisi impianmu bersama rekan lintas prodi.')
            ->assertSee('Platform Lomba Kampus')
            ->assertDontSee('Smart Match')
            ->assertDontSee('Real-Time');
    }
}
