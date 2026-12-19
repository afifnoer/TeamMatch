<?php

namespace App\Observers;

use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;

class AuditActivityObserver
{
    /**
     * Atribut noise/sensitif yang diabaikan saat mencatat perubahan otomatis.
     *
     * @var list<string>
     */
    private const IGNORED_ATTRIBUTES = [
        'updated_at',
        'created_at',
        'password',
        'remember_token',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function created(Model $model): void
    {
        $attributes = array_diff_key(
            $model->getAttributes(),
            array_flip(self::IGNORED_ATTRIBUTES),
        );

        $this->auditLogService->record(
            action: $this->actionName($model, 'created'),
            model: $model,
            oldValues: null,
            newValues: $attributes,
        );
    }

    public function updated(Model $model): void
    {
        $changes = array_diff_key(
            $model->getChanges(),
            array_flip(self::IGNORED_ATTRIBUTES),
        );

        if ($changes === []) {
            return;
        }

        $oldValues = [];
        foreach (array_keys($changes) as $key) {
            $oldValues[$key] = $model->getOriginal($key);
        }

        $this->auditLogService->record(
            action: $this->actionName($model, 'updated'),
            model: $model,
            oldValues: $oldValues,
            newValues: $changes,
        );
    }

    public function deleted(Model $model): void
    {
        $oldValues = array_diff_key(
            $model->getOriginal(),
            array_flip(self::IGNORED_ATTRIBUTES),
        );

        $this->auditLogService->record(
            action: $this->actionName($model, 'deleted'),
            model: $model,
            oldValues: $oldValues,
            newValues: null,
        );
    }

    private function actionName(Model $model, string $event): string
    {
        $entity = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', class_basename($model)));

        return "{$entity}.{$event}";
    }
}
