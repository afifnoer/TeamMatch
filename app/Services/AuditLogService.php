<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    /**
     * Field sensitif yang dilarang keras masuk ke tabel activity_logs (SR-07).
     *
     * @var list<string>
     */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
        'secret',
        'api_token',
        'otp',
        'otp_hash',
        'reset_token',
        'reset_token_hash',
    ];

    /**
     * Rekam aksi mutasi penting secara immutable ke tabel activity_logs (NFR-06, AUD-08).
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        string $action,
        Model|string $model,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null,
        ?int $modelId = null,
    ): ActivityLog {
        $resolvedUserId = $actor?->id ?? Auth::id();
        $resolvedModelType = $model instanceof Model ? $model::class : $model;
        $resolvedModelId = $model instanceof Model ? (int) $model->getKey() : $modelId;

        $ipAddress = null;
        if (! app()->runningInConsole() || app()->runningUnitTests()) {
            $ipAddress = request()?->ip();
        }

        return ActivityLog::query()->create([
            'user_id' => $resolvedUserId !== null ? (int) $resolvedUserId : null,
            'action' => $action,
            'model_type' => $resolvedModelType,
            'model_id' => $resolvedModelId,
            'old_values' => $oldValues !== null ? $this->sanitizePayload($oldValues) : null,
            'new_values' => $newValues !== null ? $this->sanitizePayload($newValues) : null,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }

    /**
     * Hapus kunci sensitif (password, remember_token, dsb.) dan normalisasi nilai untuk JSONB.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function sanitizePayload(array $payload): array
    {
        $sanitized = [];

        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (in_array($normalizedKey, self::REDACTED_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizePayload($value);
            } elseif ($value instanceof BackedEnum) {
                $sanitized[$key] = $value->value;
            } elseif ($value instanceof DateTimeInterface) {
                $sanitized[$key] = $value->format('c');
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
