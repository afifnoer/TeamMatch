<?php

namespace App\Services;

use App\Exceptions\OtpDeliveryException;
use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class PasswordResetOtpService
{
    public const OTP_LENGTH = 6;

    public const OTP_TTL_MINUTES = 5;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_VERIFICATION_ATTEMPTS = 5;

    public const RESET_SESSION_TTL_MINUTES = 10;

    /**
     * Kirim kode OTP 6 digit untuk email terdaftar dan aktif.
     * Menerapkan anti-enumeration (email tak terdaftar/nonaktif tetap melalui respons & cooldown seragam).
     *
     * @return array{status: 'sent'|'cooldown', cooldown: int, expires_at?: CarbonInterface}
     *
     * @throws OtpDeliveryException
     */
    public function sendOtp(string $email, ?string $ipAddress = null): array
    {
        $normalizedEmail = $this->normalizeEmail($email);

        $remainingCooldown = $this->getCooldownRemainingSeconds($normalizedEmail);
        if ($remainingCooldown > 0) {
            return [
                'status' => 'cooldown',
                'cooldown' => $remainingCooldown,
            ];
        }

        $user = User::query()
            ->where('email', $normalizedEmail)
            ->first();

        // Opsi A (Anti-Enumeration): tidak mengirim email atau membuat record DB untuk akun tidak terdaftar/nonaktif
        if (! $user || ! $user->is_active) {
            $this->setCooldown($normalizedEmail);

            return [
                'status' => 'sent',
                'cooldown' => self::RESEND_COOLDOWN_SECONDS,
                'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
            ];
        }

        $otpCode = $this->generateOtpCode();
        $expiresAt = now()->addMinutes(self::OTP_TTL_MINUTES);

        $otpRecord = PasswordResetOtp::query()->create([
            'user_id' => $user->id,
            'email' => $normalizedEmail,
            'otp_hash' => Hash::make($otpCode),
            'expires_at' => $expiresAt,
            'attempts' => 0,
            'ip_address' => $ipAddress,
        ]);

        try {
            Mail::to($user->email)->send(new PasswordResetOtpMail(
                user: $user,
                otpCode: $otpCode,
                expiresInMinutes: self::OTP_TTL_MINUTES,
                expiresAt: $expiresAt,
            ));
        } catch (Throwable $exception) {
            // Hapus OTP yang gagal terkirim agar OTP lama (jika ada) tetap utuh & cooldown tidak terkunci
            $otpRecord->delete();

            Log::error('Gagal mengirim email OTP reset kata sandi.', [
                'user_id' => $user->id,
                'mailer' => config('mail.default'),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw new OtpDeliveryException(
                'Gagal mengirim email kode OTP saat ini. Layanan email sedang mengalami kendala, silakan coba beberapa saat lagi.',
                0,
                $exception
            );
        }

        // Invalidasi seluruh OTP lama yang belum dipakai untuk email ini
        PasswordResetOtp::query()
            ->where('email', $normalizedEmail)
            ->where('id', '!=', $otpRecord->id)
            ->whereNull('used_at')
            ->whereNull('invalidated_at')
            ->update(['invalidated_at' => now()]);

        $this->setCooldown($normalizedEmail);

        return [
            'status' => 'sent',
            'cooldown' => self::RESEND_COOLDOWN_SECONDS,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Hitung sisa detik cooldown kirim ulang OTP dari sisi server (Cache + DB).
     */
    public function getCooldownRemainingSeconds(string $email): int
    {
        $normalizedEmail = $this->normalizeEmail($email);
        $nowTimestamp = now()->getTimestamp();

        $cacheAvailableAt = Cache::get($this->cooldownCacheKey($normalizedEmail));
        $cacheRemaining = is_numeric($cacheAvailableAt)
            ? max(0, (int) $cacheAvailableAt - $nowTimestamp)
            : 0;

        $latestCreatedAt = PasswordResetOtp::query()
            ->where('email', $normalizedEmail)
            ->latest('id')
            ->value('created_at');

        $dbRemaining = 0;
        if ($latestCreatedAt !== null) {
            $dbAvailableAt = Carbon::parse($latestCreatedAt)
                ->addSeconds(self::RESEND_COOLDOWN_SECONDS)
                ->getTimestamp();
            $dbRemaining = max(0, $dbAvailableAt - $nowTimestamp);
        }

        return max($cacheRemaining, $dbRemaining);
    }

    /**
     * Verifikasi kode OTP 6 digit secara atomik (single-use & proteksi brute-force per OTP).
     *
     * @return array{valid: bool, message?: string, reset_token?: string}
     */
    public function verifyOtp(string $email, string $otp): array
    {
        $normalizedEmail = $this->normalizeEmail($email);
        $normalizedOtp = preg_replace('/\D+/', '', $otp) ?? '';

        return DB::transaction(function () use ($normalizedEmail, $normalizedOtp): array {
            /** @var PasswordResetOtp|null $record */
            $record = PasswordResetOtp::query()
                ->where('email', $normalizedEmail)
                ->whereNull('verified_at')
                ->whereNull('used_at')
                ->whereNull('invalidated_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $record) {
                return [
                    'valid' => false,
                    'message' => 'Kode OTP tidak valid atau telah kedaluwarsa. Silakan periksa kembali atau kirim ulang kode baru.',
                ];
            }

            if ($record->isExpired()) {
                $record->forceFill(['invalidated_at' => now()])->save();

                return [
                    'valid' => false,
                    'message' => 'Kode OTP telah kedaluwarsa (batas waktu 5 menit). Silakan kirim ulang kode OTP baru.',
                ];
            }

            if ($record->attempts >= self::MAX_VERIFICATION_ATTEMPTS) {
                $record->forceFill(['invalidated_at' => now()])->save();

                return [
                    'valid' => false,
                    'message' => 'Batas percobaan verifikasi OTP telah tercapai. Silakan kirim ulang kode OTP baru.',
                ];
            }

            if (! Hash::check($normalizedOtp, $record->otp_hash)) {
                $newAttempts = $record->attempts + 1;
                $updates = ['attempts' => $newAttempts];

                if ($newAttempts >= self::MAX_VERIFICATION_ATTEMPTS) {
                    $updates['invalidated_at'] = now();
                }

                $record->forceFill($updates)->save();

                $remainingAttempts = max(0, self::MAX_VERIFICATION_ATTEMPTS - $newAttempts);

                if ($remainingAttempts === 0) {
                    return [
                        'valid' => false,
                        'message' => 'Kode OTP tidak sesuai dan batas percobaan telah tercapai. Silakan kirim ulang kode OTP baru.',
                    ];
                }

                return [
                    'valid' => false,
                    'message' => "Kode OTP yang Anda masukkan tidak sesuai. Sisa percobaan: {$remainingAttempts} kali.",
                ];
            }

            $user = $record->user;
            if (! $user || ! $user->is_active) {
                $record->forceFill(['invalidated_at' => now()])->save();

                return [
                    'valid' => false,
                    'message' => 'Kode OTP tidak valid atau telah kedaluwarsa. Silakan hubungi pengelola platform.',
                ];
            }

            $resetToken = Str::random(64);

            $record->forceFill([
                'verified_at' => now(),
                'reset_token_hash' => hash('sha256', $resetToken),
                'reset_token_expires_at' => now()->addMinutes(self::RESET_SESSION_TTL_MINUTES),
            ])->save();

            return [
                'valid' => true,
                'reset_token' => $resetToken,
            ];
        });
    }

    /**
     * Cek apakah token hasil verifikasi OTP masih valid untuk membuka form kata sandi baru.
     */
    public function hasValidResetSession(string $email, string $resetToken): bool
    {
        $normalizedEmail = $this->normalizeEmail($email);

        if ($normalizedEmail === '' || $resetToken === '') {
            return false;
        }

        /** @var PasswordResetOtp|null $record */
        $record = PasswordResetOtp::query()
            ->where('email', $normalizedEmail)
            ->whereNotNull('verified_at')
            ->whereNull('used_at')
            ->whereNull('invalidated_at')
            ->latest('id')
            ->first();

        if (! $record || ! $record->isUsableForPasswordReset()) {
            return false;
        }

        return hash_equals((string) $record->reset_token_hash, hash('sha256', $resetToken));
    }

    /**
     * Perbarui kata sandi pengguna setelah verifikasi OTP valid, tandai single-use, dan cabut seluruh sesi lama.
     */
    public function resetPassword(string $email, string $resetToken, string $newPassword): ?User
    {
        $normalizedEmail = $this->normalizeEmail($email);

        $updatedUser = DB::transaction(function () use ($normalizedEmail, $resetToken, $newPassword): ?User {
            /** @var PasswordResetOtp|null $record */
            $record = PasswordResetOtp::query()
                ->where('email', $normalizedEmail)
                ->whereNotNull('verified_at')
                ->whereNull('used_at')
                ->whereNull('invalidated_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $record || ! $record->isUsableForPasswordReset()) {
                return null;
            }

            if (! hash_equals((string) $record->reset_token_hash, hash('sha256', $resetToken))) {
                return null;
            }

            $user = $record->user;
            if (! $user || ! $user->is_active) {
                $record->forceFill(['invalidated_at' => now()])->save();

                return null;
            }

            $user->forceFill([
                'password' => Hash::make($newPassword),
                'remember_token' => Str::random(60),
                'password_changed_at' => now(),
            ])->save();

            $now = now();
            $record->forceFill(['used_at' => $now])->save();

            PasswordResetOtp::query()
                ->where('email', $normalizedEmail)
                ->where('id', '!=', $record->id)
                ->whereNull('used_at')
                ->whereNull('invalidated_at')
                ->update(['invalidated_at' => $now]);

            if (config('session.driver') === 'database') {
                $sessionTable = (string) config('session.table', 'sessions');
                if (Schema::hasTable($sessionTable)) {
                    DB::table($sessionTable)->where('user_id', $user->id)->delete();
                }
            }

            return $user;
        });

        if (! $updatedUser) {
            return null;
        }

        $this->clearCooldown($normalizedEmail);
        event(new PasswordReset($updatedUser));

        return $updatedUser;
    }

    public function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private function generateOtpCode(): string
    {
        $max = (10 ** self::OTP_LENGTH) - 1;

        return str_pad((string) random_int(0, $max), self::OTP_LENGTH, '0', STR_PAD_LEFT);
    }

    private function cooldownCacheKey(string $normalizedEmail): string
    {
        return 'password_reset_otp:cooldown:'.hash('sha256', $normalizedEmail);
    }

    private function setCooldown(string $normalizedEmail): void
    {
        $availableAt = now()->addSeconds(self::RESEND_COOLDOWN_SECONDS)->getTimestamp();
        Cache::put(
            $this->cooldownCacheKey($normalizedEmail),
            $availableAt,
            self::RESEND_COOLDOWN_SECONDS
        );
    }

    private function clearCooldown(string $normalizedEmail): void
    {
        Cache::forget($this->cooldownCacheKey($normalizedEmail));
    }
}
