<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PasswordResetOtp extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'email',
        'otp_hash',
        'expires_at',
        'attempts',
        'verified_at',
        'reset_token_hash',
        'reset_token_expires_at',
        'used_at',
        'invalidated_at',
        'ip_address',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'otp_hash',
        'reset_token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'reset_token_expires_at' => 'datetime',
            'used_at' => 'datetime',
            'invalidated_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    public function isResetTokenExpired(): bool
    {
        return $this->reset_token_expires_at === null || $this->reset_token_expires_at->isPast();
    }

    public function isUsableForVerification(): bool
    {
        return $this->verified_at === null
            && $this->used_at === null
            && $this->invalidated_at === null
            && ! $this->isExpired();
    }

    public function isUsableForPasswordReset(): bool
    {
        return $this->verified_at !== null
            && $this->used_at === null
            && $this->invalidated_at === null
            && $this->reset_token_hash !== null
            && ! $this->isResetTokenExpired();
    }
}
