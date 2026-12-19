<?php

namespace App\Jobs;

use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendNotificationJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<int>  $userIds
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public readonly array $userIds,
        public readonly string $type,
        public readonly string $title,
        public readonly string $message,
        public readonly array $data = [],
    ) {}

    public function handle(NotificationService $notificationService): void
    {
        foreach ($this->userIds as $userId) {
            $notificationService->send(
                user: $userId,
                type: $this->type,
                title: $this->title,
                message: $this->message,
                data: $this->data,
            );
        }
    }
}
