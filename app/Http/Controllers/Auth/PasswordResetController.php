<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\OtpDeliveryException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyPasswordResetOtpRequest;
use App\Services\PasswordResetOtpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PasswordResetController extends Controller
{
    private const SESSION_EMAIL = 'password_reset.email';

    private const SESSION_VERIFIED_EMAIL = 'password_reset.verified_email';

    private const SESSION_VERIFIED_TOKEN = 'password_reset.verified_token';

    public function __construct(
        private readonly PasswordResetOtpService $otpService,
    ) {}

    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = $this->otpService->normalizeEmail((string) $request->input('email'));

        $request->session()->forget([
            self::SESSION_VERIFIED_EMAIL,
            self::SESSION_VERIFIED_TOKEN,
        ]);

        try {
            $result = $this->otpService->sendOtp($email, $request->ip());
        } catch (OtpDeliveryException $exception) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', $exception->getMessage());
        }

        $request->session()->put(self::SESSION_EMAIL, $email);

        if ($result['status'] === 'cooldown') {
            return redirect()
                ->route('password.otp.form')
                ->with('info', "Kode OTP sebelumnya baru saja dikirim. Silakan periksa email Anda atau tunggu {$result['cooldown']} detik untuk mengirim ulang.");
        }

        return redirect()
            ->route('password.otp.form')
            ->with('success', 'Jika email terdaftar dan aktif di sistem kami, kode OTP 6 digit telah dikirimkan. Kode berlaku selama 5 menit.');
    }

    public function verifyOtpForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);

        if (! is_string($email) || trim($email) === '') {
            return redirect()
                ->route('password.request')
                ->with('info', 'Silakan masukkan alamat email terdaftar Anda terlebih dahulu untuk menerima kode OTP.');
        }

        return view('auth.verify-otp', [
            'email' => $email,
            'cooldownRemaining' => $this->otpService->getCooldownRemainingSeconds($email),
            'otpTtlMinutes' => PasswordResetOtpService::OTP_TTL_MINUTES,
        ]);
    }

    public function verifyOtp(VerifyPasswordResetOtpRequest $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);

        if (! is_string($email) || trim($email) === '') {
            return redirect()
                ->route('password.request')
                ->with('warning', 'Sesi permintaan OTP tidak ditemukan. Silakan masukkan kembali alamat email Anda.');
        }

        $result = $this->otpService->verifyOtp($email, (string) $request->input('otp'));

        if (! $result['valid']) {
            return back()
                ->withErrors(['otp' => $result['message'] ?? 'Kode OTP tidak valid.']);
        }

        $request->session()->put([
            self::SESSION_VERIFIED_EMAIL => $email,
            self::SESSION_VERIFIED_TOKEN => $result['reset_token'],
        ]);

        return redirect()
            ->route('password.reset')
            ->with('success', 'Kode OTP berhasil diverifikasi. Silakan buat kata sandi baru Anda.');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);

        if (! is_string($email) || trim($email) === '') {
            return redirect()
                ->route('password.request')
                ->with('warning', 'Sesi permintaan OTP tidak ditemukan. Silakan masukkan kembali alamat email Anda.');
        }

        try {
            $result = $this->otpService->sendOtp($email, $request->ip());
        } catch (OtpDeliveryException $exception) {
            return redirect()
                ->route('password.otp.form')
                ->with('error', $exception->getMessage());
        }

        if ($result['status'] === 'cooldown') {
            return redirect()
                ->route('password.otp.form')
                ->with('warning', "Mohon tunggu {$result['cooldown']} detik sebelum mengirim ulang kode OTP.");
        }

        $request->session()->forget([
            self::SESSION_VERIFIED_EMAIL,
            self::SESSION_VERIFIED_TOKEN,
        ]);

        return redirect()
            ->route('password.otp.form')
            ->with('success', 'Kode OTP baru telah dikirim jika email Anda terdaftar dan aktif. Kode OTP sebelumnya tidak lagi berlaku.');
    }

    public function resetForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_VERIFIED_EMAIL);
        $resetToken = $request->session()->get(self::SESSION_VERIFIED_TOKEN);

        if (
            ! is_string($email)
            || ! is_string($resetToken)
            || ! $this->otpService->hasValidResetSession($email, $resetToken)
        ) {
            $this->clearResetSession($request);

            return redirect()
                ->route('password.request')
                ->with('warning', 'Sesi verifikasi OTP tidak valid atau telah kedaluwarsa. Silakan mulai ulang proses reset kata sandi.');
        }

        return view('auth.reset-password', [
            'email' => $email,
        ]);
    }

    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_VERIFIED_EMAIL);
        $resetToken = $request->session()->get(self::SESSION_VERIFIED_TOKEN);

        if (! is_string($email) || ! is_string($resetToken)) {
            $this->clearResetSession($request);

            return redirect()
                ->route('password.request')
                ->with('warning', 'Sesi verifikasi OTP tidak ditemukan. Silakan ulangi proses verifikasi OTP.');
        }

        $user = $this->otpService->resetPassword(
            email: $email,
            resetToken: $resetToken,
            newPassword: (string) $request->input('password'),
        );

        $this->clearResetSession($request);

        if (! $user) {
            return redirect()
                ->route('password.request')
                ->with('warning', 'Sesi reset kata sandi tidak valid atau sudah digunakan. Silakan minta kode OTP baru.');
        }

        return redirect()
            ->route('login')
            ->with('success', 'Kata sandi Anda berhasil diperbarui. Seluruh sesi lama telah dihentikan; silakan masuk kembali.');
    }

    private function clearResetSession(Request $request): void
    {
        $request->session()->forget([
            self::SESSION_EMAIL,
            self::SESSION_VERIFIED_EMAIL,
            self::SESSION_VERIFIED_TOKEN,
        ]);
    }
}
