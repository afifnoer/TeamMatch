<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RegisterAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_register_atomically_and_receives_verification_email(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => '  Budi   Santoso  ',
            'email' => 'BUDI@student.ac.id',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'nim' => '2300018999',
            'prodi' => '  Teknik   Informatika  ',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('success');

        $user = User::query()->where('email', 'budi@student.ac.id')->first();
        $this->assertNotNull($user);
        $this->assertSame('Budi Santoso', $user->name);
        $this->assertSame(UserRole::STUDENT, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->email_verified_at);

        // AC-02.1 & SR-07: password ter-hash, bukan plaintext
        $this->assertNotSame('Rahasia123', $user->getRawOriginal('password'));
        $this->assertTrue(Hash::check('Rahasia123', $user->getRawOriginal('password')));

        // Profil mahasiswa dibuat atomik dengan profile_completion = 0
        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $user->id,
            'nim' => '2300018999',
            'prodi' => 'Teknik Informatika',
            'profile_completion' => 0,
        ]);

        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_duplicate_email_and_duplicate_nim(): void
    {
        $existingUser = User::factory()->student()->create([
            'email' => 'existing@student.ac.id',
        ]);
        StudentProfile::factory()->create([
            'user_id' => $existingUser->id,
            'nim' => '2300018111',
        ]);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Mahasiswa Baru',
            'email' => 'existing@student.ac.id',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'nim' => '2300018111',
            'prodi' => 'Teknik Informatika',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['email', 'nim']);
        $this->assertGuest();
    }

    public function test_registration_validates_password_complexity_letters_and_numbers(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Mahasiswa Uji',
            'email' => 'uji@student.ac.id',
            'password' => 'abcdefgh',
            'password_confirmation' => 'abcdefgh',
            'nim' => '2300018222',
            'prodi' => 'Sistem Informasi',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['password']);
        $this->assertDatabaseMissing('users', ['email' => 'uji@student.ac.id']);
    }

    public function test_unverified_user_is_blocked_from_verified_routes_and_can_verify_via_signed_link(): void
    {
        // Daftarkan rute uji sementara ber-middleware verified (AC-02.2)
        Route::middleware(['web', 'auth', 'active', 'verified'])->get('/_test/verified-only', fn () => response('ok'));

        $user = User::factory()->student()->unverified()->create();
        StudentProfile::factory()->create(['user_id' => $user->id]);

        // AC-02.2: akun belum terverifikasi dialihkan ke verification.notice
        $this->actingAs($user)
            ->get('/_test/verified-only')
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verifikasi Alamat Email Anda');

        // Link bertanda tangan tidak valid ditolak 403
        $this->actingAs($user)
            ->get(route('verification.verify', [
                'id' => $user->id,
                'hash' => sha1('wrong@example.com'),
            ]))
            ->assertForbidden();

        // Link signed valid memverifikasi email
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect('/_test/verified-only')
            ->assertSessionHas('success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->actingAs($user->fresh())
            ->get('/_test/verified-only')
            ->assertOk();
    }

    public function test_smart_redirect_intended_url_is_preserved_across_register_and_verification(): void
    {
        Notification::fake();

        $competitionUrl = route('competitions.show', ['competition' => 42]);

        // 1. Tamu klik detail lomba -> redirect login + simpan url.intended
        $this->get($competitionUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', $competitionUrl);

        // 2. Tamu pindah ke halaman register -> url.intended tetap tersimpan (AUD-18)
        $this->get(route('register'))
            ->assertOk()
            ->assertSessionHas('url.intended', $competitionUrl);

        // 3. Daftar -> ke verification.notice
        $this->post(route('register.store'), [
            'name' => 'Rina Kartika',
            'email' => 'rina@student.ac.id',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'nim' => '2300018777',
            'prodi' => 'Ilmu Komputer',
        ])->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'rina@student.ac.id')->firstOrFail();

        // 4. Klik link verifikasi -> langsung mendarat ke competitionUrl
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->get($verificationUrl)->assertRedirect($competitionUrl);
    }

    public function test_verification_resend_works_and_is_rate_limited(): void
    {
        Notification::fake();

        $user = User::factory()->student()->unverified()->create();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->actingAs($user)
                ->from(route('verification.notice'))
                ->post(route('verification.send'))
                ->assertRedirect(route('verification.notice'))
                ->assertSessionHas('success');
        }

        // Percobaan ke-6 dalam 1 menit terkena throttle:auth (429)
        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertTooManyRequests();
    }
}
