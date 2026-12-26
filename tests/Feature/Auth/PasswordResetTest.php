<?php

namespace Tests\Feature\Auth;

use App\Mail\PasswordResetOtpMail;
use App\Models\ActivityLog;
use App\Models\PasswordResetOtp;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\PasswordResetOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_end_to_end_otp_password_reset_flow_updates_password_rotates_token_and_revokes_sessions(): void
    {
        Mail::fake();

        $user = User::factory()->student()->create([
            'name' => 'Raka Pratama',
            'email' => 'revoke@teammatch.ac.id',
            'password' => Hash::make('OldPass123'),
            'remember_token' => 'old-remember-token',
            'is_active' => true,
        ]);
        StudentProfile::factory()->create(['user_id' => $user->id]);

        // Langkah 1: Buka halaman lupa kata sandi & minta OTP
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Kirim Kode OTP');

        $this->post(route('password.email'), [
            'email' => 'REVOKE@teammatch.ac.id ',
        ])
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHas('success');

        $capturedOtp = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use ($user, &$capturedOtp): bool {
            $capturedOtp = $mail->otpCode;

            $html = $mail->render();
            $text = view('emails.auth.password-reset-otp-text', $mail->content()->with)->render();

            $this->assertMatchesRegularExpression('/^\d{6}$/', $mail->otpCode);
            $this->assertSame(5, $mail->expiresInMinutes);
            $this->assertStringContainsString($user->name, $html);
            $this->assertStringContainsString($mail->otpCode, $html);
            $this->assertStringContainsString('5 menit', $html);
            $this->assertStringContainsString('satu kali', $html);
            $this->assertStringContainsString('Peringatan Keamanan', $html);
            $this->assertStringContainsString('WIB', $html);
            $this->assertStringContainsString($mail->otpCode, $text);

            return $mail->hasTo($user->email);
        });

        $this->assertNotNull($capturedOtp);

        // OTP di database harus tersimpan sebagai hash, bukan plaintext
        $otpRecord = PasswordResetOtp::query()->where('email', $user->email)->first();
        $this->assertNotNull($otpRecord);
        $this->assertNotSame($capturedOtp, $otpRecord->otp_hash);
        $this->assertTrue(Hash::check($capturedOtp, $otpRecord->otp_hash));

        // Langkah 2: Buka halaman verifikasi OTP & verifikasi kode
        $this->get(route('password.otp.form'))
            ->assertOk()
            ->assertSee('Verifikasi Kode OTP')
            ->assertSee($user->email);

        $this->post(route('password.otp.verify'), [
            'otp' => $capturedOtp,
        ])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('success');

        // Langkah 3: Buka form atur kata sandi baru & simpan
        $this->get(route('password.reset'))
            ->assertOk()
            ->assertSee('Atur Kata Sandi Baru')
            ->assertSee('OTP Terverifikasi');

        $oldSessionStartedAt = now()->subMinutes(5)->format('Y-m-d H:i:s.uP');

        $response = $this->post(route('password.update'), [
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        // SR-07: password & OTP tidak pernah muncul di response maupun activity_logs
        $this->assertStringNotContainsString('NewPass456', (string) $response->getContent());
        $this->assertStringNotContainsString($capturedOtp, (string) $response->getContent());

        $logsDump = json_encode(ActivityLog::query()->get()->toArray());
        $this->assertStringNotContainsString('NewPass456', (string) $logsDump);
        $this->assertStringNotContainsString($capturedOtp, (string) $logsDump);

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('NewPass456', $freshUser->getRawOriginal('password')));
        $this->assertFalse(Hash::check('OldPass123', $freshUser->getRawOriginal('password')));
        $this->assertNotSame('old-remember-token', $freshUser->remember_token);
        $this->assertNotNull($freshUser->password_changed_at);

        $otpRecord->refresh();
        $this->assertNotNull($otpRecord->verified_at);
        $this->assertNotNull($otpRecord->used_at);

        // AUD-16: sesi lama yang login sebelum password_changed_at langsung dibatalkan oleh EnsureAccountActive
        $this->actingAs($freshUser)
            ->withSession(['auth.authenticated_at' => $oldSessionStartedAt])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('warning');

        $this->assertGuest();

        // Login dengan kata sandi baru berhasil
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'NewPass456',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_cannot_access_or_submit_password_reset_without_verified_otp(): void
    {
        $user = User::factory()->student()->create([
            'email' => 'guard@teammatch.ac.id',
        ]);

        $this->get(route('password.reset'))
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('warning');

        $this->post(route('password.update'), [
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
        ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('warning');

        // Bahkan jika hanya email ada di session tanpa verifikasi OTP, tetap ditolak
        $this->withSession(['password_reset.email' => $user->email])
            ->get(route('password.reset'))
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('warning');
    }

    public function test_otp_expires_after_five_minutes_and_cannot_be_verified(): void
    {
        Mail::fake();

        $user = User::factory()->student()->create([
            'email' => 'expired@teammatch.ac.id',
        ]);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.otp.form'));

        $otpCode = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$otpCode): bool {
            $otpCode = $mail->otpCode;

            return true;
        });

        // Lewati batas masa berlaku 5 menit
        $this->travel(5)->minutes();
        $this->travel(1)->seconds();

        $this->post(route('password.otp.verify'), [
            'otp' => $otpCode,
        ])->assertSessionHasErrors(['otp']);

        $record = PasswordResetOtp::query()->where('email', $user->email)->first();
        $this->assertNotNull($record?->invalidated_at);
        $this->assertNull($record?->verified_at);
    }

    public function test_otp_is_strictly_single_use_and_reset_session_cannot_be_reused(): void
    {
        Mail::fake();

        $user = User::factory()->student()->create([
            'email' => 'singleuse@teammatch.ac.id',
            'password' => Hash::make('OldPass123'),
        ]);

        $this->post(route('password.email'), ['email' => $user->email]);

        $otpCode = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$otpCode): bool {
            $otpCode = $mail->otpCode;

            return true;
        });

        // Verifikasi pertama berhasil
        $this->post(route('password.otp.verify'), ['otp' => $otpCode])
            ->assertRedirect(route('password.reset'));

        $capturedVerifiedToken = session('password_reset.verified_token');
        $this->assertIsString($capturedVerifiedToken);

        // OTP yang sama tidak dapat diverifikasi kedua kalinya
        $this->withSession(['password_reset.email' => $user->email])
            ->post(route('password.otp.verify'), ['otp' => $otpCode])
            ->assertSessionHasErrors(['otp']);

        // Reset password pertama berhasil
        $this->withSession([
            'password_reset.email' => $user->email,
            'password_reset.verified_email' => $user->email,
            'password_reset.verified_token' => $capturedVerifiedToken,
        ])->post(route('password.update'), [
            'password' => 'FirstNewPass123',
            'password_confirmation' => 'FirstNewPass123',
        ])->assertRedirect(route('login'));

        // Replay token sesi reset yang sudah dipakai harus ditolak
        $this->withSession([
            'password_reset.verified_email' => $user->email,
            'password_reset.verified_token' => $capturedVerifiedToken,
        ])->post(route('password.update'), [
            'password' => 'SecondHijack999',
            'password_confirmation' => 'SecondHijack999',
        ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('warning');

        $this->assertTrue(Hash::check('FirstNewPass123', $user->fresh()->getRawOriginal('password')));
    }

    public function test_resend_otp_enforces_60_second_cooldown_and_invalidates_previous_otp(): void
    {
        Mail::fake();

        $user = User::factory()->student()->create([
            'email' => 'resend@teammatch.ac.id',
        ]);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.otp.form'));

        $sentCodes = [];
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$sentCodes): bool {
            $sentCodes[] = $mail->otpCode;

            return true;
        });
        $this->assertCount(1, $sentCodes);

        // Kirim ulang sebelum 60 detik harus ditolak oleh cooldown
        $this->post(route('password.otp.resend'))
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHas('warning');

        Mail::assertSentCount(1);

        // Setelah 61 detik, kirim ulang berhasil & menginvalidasi OTP lama
        $this->travel(61)->seconds();

        $this->post(route('password.otp.resend'))
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHas('success');

        Mail::assertSentCount(2);

        $allCodes = [];
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$allCodes): bool {
            $allCodes[] = $mail->otpCode;

            return true;
        });

        $firstOtp = $allCodes[0];
        $secondOtp = $allCodes[1];

        $records = PasswordResetOtp::query()->where('email', $user->email)->orderBy('id')->get();
        $this->assertCount(2, $records);
        $this->assertNotNull($records[0]->invalidated_at);
        $this->assertNull($records[1]->invalidated_at);

        // OTP lama tidak lagi valid (kecuali kebetulan identik 1:1.000.000)
        if ($firstOtp !== $secondOtp) {
            $this->post(route('password.otp.verify'), ['otp' => $firstOtp])
                ->assertSessionHasErrors(['otp']);
        }

        // OTP baru valid
        $this->post(route('password.otp.verify'), ['otp' => $secondOtp])
            ->assertRedirect(route('password.reset'));
    }

    public function test_five_failed_otp_attempts_invalidate_active_otp_and_rate_limiters_block_abuse(): void
    {
        Mail::fake();

        $user = User::factory()->student()->create([
            'email' => 'bruteforce@teammatch.ac.id',
        ]);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.otp.form'));

        $realOtp = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$realOtp): bool {
            $realOtp = $mail->otpCode;

            return true;
        });

        $wrongOtp = $realOtp === '000000' ? '999999' : '000000';

        // 5 percobaan salah dalam 1 menit menginvalidasi OTP aktif tersebut
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('password.otp.verify'), ['otp' => $wrongOtp])
                ->assertSessionHasErrors(['otp']);
        }

        // Percobaan ke-6 dalam 1 menit diblokir oleh rate limiter otp-verify (429)
        $this->post(route('password.otp.verify'), ['otp' => $realOtp])
            ->assertStatus(429);

        $record = PasswordResetOtp::query()->where('email', $user->email)->first();
        $this->assertSame(5, $record?->attempts);
        $this->assertNotNull($record?->invalidated_at);

        // Bahkan setelah limiter 1 menit reset, OTP asli tetap tidak berlaku karena sudah diinvalidasi
        $this->travel(61)->seconds();
        $this->post(route('password.otp.verify'), ['otp' => $realOtp])
            ->assertSessionHasErrors(['otp']);
    }

    public function test_otp_send_rate_limiter_blocks_excessive_requests_with_429(): void
    {
        Mail::fake();

        $user = User::factory()->student()->create([
            'email' => 'spam@teammatch.ac.id',
        ]);

        // Batas otp-send per email adalah 3 permintaan / 10 menit
        for ($i = 1; $i <= 3; $i++) {
            $this->post(route('password.email'), ['email' => $user->email])
                ->assertRedirect(route('password.otp.form'));
        }

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertStatus(429);
    }

    public function test_smtp_delivery_failure_shows_informative_error_and_does_not_lock_cooldown(): void
    {
        $user = User::factory()->student()->create([
            'email' => 'smtperror@teammatch.ac.id',
        ]);

        $pendingMail = \Mockery::mock();
        $pendingMail->shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('Connection to smtp-relay.brevo.com:587 timed out'));

        Mail::shouldReceive('to')
            ->once()
            ->with($user->email)
            ->andReturn($pendingMail);

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email]);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHas('error');

        // Pesan error ramah pengguna & tidak membocorkan detail internal SMTP
        $errorFlash = (string) session('error');
        $this->assertStringContainsString('Gagal mengirim email kode OTP', $errorFlash);
        $this->assertStringNotContainsString('smtp-relay.brevo.com', $errorFlash);

        // Tidak ada record OTP yang tersisa dan cooldown tidak terkunci
        $this->assertDatabaseCount('password_reset_otps', 0);

        $service = app(PasswordResetOtpService::class);
        $this->assertSame(0, $service->getCooldownRemainingSeconds($user->email));
    }

    public function test_anti_enumeration_for_unregistered_email_and_inactive_user(): void
    {
        Mail::fake();
        RateLimiter::clear('otp-send|ip|127.0.0.1');

        // 1. Email tidak terdaftar
        $this->post(route('password.email'), [
            'email' => 'tidak-terdaftar@teammatch.ac.id',
        ])
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHas('success');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_reset_otps', 0);

        // Cooldown 60 detik tetap aktif demi perilaku identik
        $service = app(PasswordResetOtpService::class);
        $this->assertGreaterThan(0, $service->getCooldownRemainingSeconds('tidak-terdaftar@teammatch.ac.id'));

        // 2. Akun nonaktif
        $inactiveUser = User::factory()->student()->create([
            'email' => 'nonaktif@teammatch.ac.id',
            'is_active' => false,
        ]);

        $this->post(route('password.email'), [
            'email' => $inactiveUser->email,
        ])
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHas('success');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_reset_otps', 0);
    }

    public function test_purge_expired_otps_command_removes_only_stale_records(): void
    {
        $user = User::factory()->student()->create();

        $freshOtp = PasswordResetOtp::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'otp_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(5),
        ]);

        $staleExpiredOtp = PasswordResetOtp::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'otp_hash' => Hash::make('654321'),
            'expires_at' => now()->subHours(25),
        ]);

        $staleUsedOtp = PasswordResetOtp::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'otp_hash' => Hash::make('111222'),
            'expires_at' => now()->subHours(20),
            'used_at' => now()->subHours(26),
        ]);

        $this->artisan('auth:purge-expired-otps')->assertSuccessful();

        $this->assertDatabaseHas('password_reset_otps', ['id' => $freshOtp->id]);
        $this->assertDatabaseMissing('password_reset_otps', ['id' => $staleExpiredOtp->id]);
        $this->assertDatabaseMissing('password_reset_otps', ['id' => $staleUsedOtp->id]);
    }
}
