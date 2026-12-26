<?php

namespace App\Mail;

use App\Models\User;
use App\Support\DateTimeHelper;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $otpCode,
        public readonly int $expiresInMinutes,
        public readonly CarbonInterface $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode OTP Reset Kata Sandi — '.config('app.name', 'TeamMatch'),
        );
    }

    public function content(): Content
    {
        $timezone = DateTimeHelper::displayTimezone();
        $expiresAtLocal = $this->expiresAt->copy()->setTimezone($timezone);
        $requestedAtLocal = now()->setTimezone($timezone);

        return new Content(
            html: 'emails.auth.password-reset-otp',
            text: 'emails.auth.password-reset-otp-text',
            with: [
                'appName' => (string) config('app.name', 'TeamMatch'),
                'appUrl' => (string) config('app.url', 'http://localhost:8000'),
                'userName' => $this->user->name,
                'otpCode' => $this->otpCode,
                'expiresInMinutes' => $this->expiresInMinutes,
                'expiresAtFormatted' => $expiresAtLocal->format('d M Y, H:i').' WIB',
                'requestedAtFormatted' => $requestedAtLocal->format('d M Y, H:i').' WIB',
                'year' => now()->year,
            ],
        );
    }
}
