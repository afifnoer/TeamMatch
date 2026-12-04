<?php

namespace Tests\Feature\Auth;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_request_password_reset_link(): void
    {
        Notification::fake();

        $user = User::factory()->student()->create([
            'email' => 'resetme@teammatch.ac.id',
        ]);

        $this->get(route('password.request'))->assertOk();

        $this->post(route('password.email'), [
            'email' => 'resetme@teammatch.ac.id',
        ])->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_updates_hash_rotates_token_and_revokes_existing_sessions(): void
    {
        $user = User::factory()->student()->create([
            'email' => 'revoke@teammatch.ac.id',
            'password' => Hash::make('OldPass123'),
            'remember_token' => 'old-remember-token',
        ]);
        StudentProfile::factory()->create(['user_id' => $user->id]);

        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Atur Ulang Kata Sandi');

        $oldSessionStartedAt = now()->subMinutes(5)->format('Y-m-d H:i:s.uP');

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        // SR-07: password tidak pernah muncul di response
        $this->assertStringNotContainsString('NewPass456', (string) $response->getContent());

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('NewPass456', $freshUser->getRawOriginal('password')));
        $this->assertFalse(Hash::check('OldPass123', $freshUser->getRawOriginal('password')));
        $this->assertNotSame('old-remember-token', $freshUser->remember_token);
        $this->assertNotNull($freshUser->password_changed_at);

        // Token satu kali pakai tidak bisa dipakai ulang
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'AnotherPass789',
            'password_confirmation' => 'AnotherPass789',
        ])->assertSessionHasErrors(['email']);

        // AUD-16: sesi lama yang login sebelum password_changed_at langsung dibatalkan oleh EnsureAccountActive
        $this->actingAs($freshUser)
            ->withSession(['auth.authenticated_at' => $oldSessionStartedAt])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('warning');

        $this->assertGuest();

        // Login dengan password baru berhasil
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'NewPass456',
        ])->assertRedirect(route('dashboard'));
    }
}
