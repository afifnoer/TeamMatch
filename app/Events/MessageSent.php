<?php

namespace App\Events;

use App\Models\Message;
use App\Support\DateTimeHelper;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Message $message,
    ) {
        $this->message->loadMissing('sender:id,name,role');
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("conversation.{$this->message->conversation_id}"),
        ];
    }

    /**
     * Payload standar sesuai ROUTES_CONTRACT §4.2 & §4.4.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'sender' => [
                'id' => $this->message->sender?->id,
                'name' => $this->message->sender?->name ?? 'Pengguna',
                'role' => $this->message->sender?->role?->value ?? 'student',
            ],
            'message' => $this->message->message,
            'created_at' => $this->message->created_at?->toIso8601ZuluString(),
            'created_at_human' => $this->message->created_at
                ? DateTimeHelper::formatTimeWib($this->message->created_at)
                : '',
        ];
    }
}
