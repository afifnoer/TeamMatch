<?php

namespace App\Console\Commands;

use App\Models\PasswordResetOtp;
use Illuminate\Console\Command;

class PurgeExpiredPasswordResetOtpsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auth:purge-expired-otps';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hapus data OTP reset kata sandi yang sudah kedaluwarsa atau digunakan lebih dari 24 jam lalu.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $cutoff = now()->subHours(24);

        $deleted = PasswordResetOtp::query()
            ->where(function ($query) use ($cutoff): void {
                $query->where('expires_at', '<=', $cutoff)
                    ->orWhere('used_at', '<=', $cutoff)
                    ->orWhere('invalidated_at', '<=', $cutoff);
            })
            ->delete();

        $this->info("Berhasil membersihkan {$deleted} data OTP reset kata sandi yang kedaluwarsa.");

        return self::SUCCESS;
    }
}
