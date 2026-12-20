<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Http\Requests\Chat\StoreMessageRequest;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Message;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    /**
     * Daftar percakapan tim yang diikuti pengguna (GET /chat).
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $conversations = $this->loadUserConversations($user);
        $activeConversation = null;
        $initialMessages = [];
        $participants = collect();
        $canSendMessage = false;

        if ($conversations->isNotEmpty()) {
            /** @var Conversation $firstConversation */
            $firstConversation = $conversations->first();
            $this->markConversationReadForUser($firstConversation, $user);
            $firstConversation->setAttribute('unread_count', 0);

            $activeConversation = $this->loadActiveConversationDetails($firstConversation);
            $initialMessages = $this->formatMessages($activeConversation);
            $participants = $this->loadConversationParticipants($activeConversation);
            $canSendMessage = Gate::allows('sendMessage', $activeConversation);
        }

        return view('chat.index', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'initialMessages' => $initialMessages,
            'participants' => $participants,
            'canSendMessage' => $canSendMessage,
            'mobileShowRoom' => false,
        ]);
    }

    /**
     * Ruang chat tim tertentu (GET /chat/{conversation}).
     */
    public function show(Request $request, Conversation $conversation): View
    {
        Gate::authorize('view', $conversation);

        /** @var User $user */
        $user = $request->user();

        $this->markConversationReadForUser($conversation, $user);

        $conversations = $this->loadUserConversations($user);
        $conversations->each(static function (Conversation $conv) use ($conversation): void {
            if ((int) $conv->id === (int) $conversation->id) {
                $conv->setAttribute('unread_count', 0);
            }
        });

        $activeConversation = $this->loadActiveConversationDetails($conversation);
        $initialMessages = $this->formatMessages($activeConversation);
        $participants = $this->loadConversationParticipants($activeConversation);
        $canSendMessage = Gate::allows('sendMessage', $activeConversation);

        return view('chat.index', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'initialMessages' => $initialMessages,
            'participants' => $participants,
            'canSendMessage' => $canSendMessage,
            'mobileShowRoom' => true,
        ]);
    }

    /**
     * Kirim pesan baru via JSON internal + broadcast Reverb (POST /chat/{conversation}/messages — ROUTES_CONTRACT §4.2).
     */
    public function storeMessage(StoreMessageRequest $request, Conversation $conversation): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $message = Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'message' => $request->validated('message'),
        ]);

        $message->load('sender:id,name,role');

        $this->markConversationReadForUser($conversation, $user);
        $conversation->touch();

        try {
            broadcast(new MessageSent($message))->toOthers();
        } catch (BroadcastException $e) {
            Log::warning('Chat message broadcast skipped: '.$e->getMessage());
        }

        return response()->json([
            'id' => $message->id,
            'conversation_id' => $message->conversation_id,
            'sender' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role->value,
            ],
            'message' => $message->message,
            'created_at' => $message->created_at?->toIso8601ZuluString(),
            'created_at_human' => $message->created_at
                ? DateTimeHelper::formatTimeWib($message->created_at)
                : '',
        ], 201);
    }

    /**
     * Tandai percakapan telah dibaca oleh peserta (POST /chat/{conversation}/read — DEC-01, ROUTES_CONTRACT §4.3).
     */
    public function markRead(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        /** @var User $user */
        $user = $request->user();
        $readAt = $this->markConversationReadForUser($conversation, $user);

        return response()->json([
            'conversation_id' => $conversation->id,
            'last_read_at' => $readAt->toIso8601ZuluString(),
        ]);
    }

    /**
     * @return Collection<int, Conversation>
     */
    private function loadUserConversations(User $user): Collection
    {
        $memberships = ConversationMember::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('conversation_id');

        if ($memberships->isEmpty()) {
            return collect();
        }

        $conversationIds = $memberships->keys()->map(static fn (mixed $id): int => (int) $id)->all();

        $conversations = Conversation::query()
            ->whereIn('id', $conversationIds)
            ->with([
                'team:id,competition_id,leader_id,advisor_id,name,status,max_members',
                'competition:id,name,status',
                'messages' => static fn ($q) => $q->with('sender:id,name,role')->latest('id')->limit(1),
            ])
            ->withCount('members')
            ->get();

        // Hitung unread_count per percakapan berdasarkan conversation_members.last_read_at (DEC-01)
        foreach ($conversations as $conv) {
            /** @var ConversationMember|null $membership */
            $membership = $memberships->get($conv->id);
            $lastReadAt = $membership?->last_read_at;

            $unreadCount = Message::query()
                ->where('conversation_id', $conv->id)
                ->where('sender_id', '!=', $user->id)
                ->when($lastReadAt !== null, static fn ($q) => $q->where('created_at', '>', $lastReadAt))
                ->count();

            $latestMessage = $conv->messages->first();
            $conv->setAttribute('unread_count', $unreadCount);
            $conv->setAttribute('latest_message', $latestMessage);
            $conv->setAttribute('sort_timestamp', $latestMessage?->created_at?->getTimestamp() ?? $conv->updated_at?->getTimestamp() ?? 0);
        }

        return $conversations
            ->sortByDesc('sort_timestamp')
            ->values();
    }

    private function loadActiveConversationDetails(Conversation $conversation): Conversation
    {
        return $conversation->load([
            'team:id,competition_id,leader_id,advisor_id,name,status,max_members',
            'team.advisor:id,name',
            'competition:id,name,status,registration_end',
            'members.user:id,name,role',
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function formatMessages(Conversation $conversation): array
    {
        $messages = $conversation->messages()
            ->with('sender:id,name,role')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        return $messages->map(static fn (Message $msg): array => [
            'id' => $msg->id,
            'conversation_id' => $msg->conversation_id,
            'sender' => [
                'id' => $msg->sender?->id,
                'name' => $msg->sender?->name ?? 'Pengguna',
                'role' => $msg->sender?->role?->value ?? 'student',
            ],
            'message' => $msg->message,
            'created_at' => $msg->created_at?->toIso8601ZuluString(),
            'created_at_human' => $msg->created_at
                ? DateTimeHelper::formatTimeWib($msg->created_at)
                : '',
            'date_label' => $msg->created_at
                ? DateTimeHelper::formatDateWib($msg->created_at)
                : '',
        ])->all();
    }

    /**
     * @return Collection<int, User>
     */
    private function loadConversationParticipants(Conversation $conversation): Collection
    {
        return $conversation->members
            ->pluck('user')
            ->filter()
            ->sortBy(static function (User $participant) use ($conversation): array {
                $priority = match (true) {
                    $participant->isLecturer() => 0,
                    (int) $participant->id === (int) ($conversation->team?->leader_id ?? 0) => 1,
                    default => 2,
                };

                return [$priority, mb_strtolower($participant->name)];
            })
            ->values();
    }

    private function markConversationReadForUser(Conversation $conversation, User $user): Carbon
    {
        $now = now();

        ConversationMember::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->update(['last_read_at' => $now]);

        return $now;
    }
}
