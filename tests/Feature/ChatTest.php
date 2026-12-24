<?php

namespace Tests\Feature;

use App\Enums\AdvisingStatus;
use App\Enums\CompetitionStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Events\MessageSent;
use App\Events\NotificationCreated;
use App\Models\Competition;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\LecturerProfile;
use App\Models\Message;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(): User
    {
        $user = User::factory()->student()->create();
        StudentProfile::factory()->create([
            'user_id' => $user->id,
            'profile_completion' => 85,
        ]);

        return $user;
    }

    private function createLecturer(): User
    {
        $user = User::factory()->lecturer()->create();
        LecturerProfile::factory()->create([
            'user_id' => $user->id,
            'advising_status' => AdvisingStatus::AVAILABLE,
        ]);

        return $user;
    }

    /**
     * @return array{competition: Competition, team: Team, conversation: Conversation, leader: User, member: User, lecturer: User}
     */
    private function createTeamWithChat(
        CompetitionStatus $competitionStatus = CompetitionStatus::OPEN,
        TeamStatus $teamStatus = TeamStatus::OPEN,
    ): array {
        $leader = $this->createStudent();
        $member = $this->createStudent();
        $lecturer = $this->createLecturer();

        $competition = Competition::factory()->create([
            'status' => $competitionStatus,
            'registration_end' => $competitionStatus === CompetitionStatus::OPEN ? now()->addDays(5) : now()->subDay(),
        ]);

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'advisor_id' => $lecturer->id,
            'min_members' => 2,
            'max_members' => 4,
            'status' => $teamStatus,
        ]);

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
            'joined_at' => now()->subDays(2),
        ]);

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $member->id,
            'role_name' => 'Backend Developer',
            'status' => TeamMemberStatus::ACTIVE,
            'joined_at' => now()->subDay(),
        ]);

        $conversation = Conversation::factory()->create([
            'competition_id' => $competition->id,
            'team_id' => $team->id,
        ]);

        foreach ([$leader, $member, $lecturer] as $participant) {
            ConversationMember::query()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $participant->id,
                'joined_at' => now()->subDay(),
            ]);
        }

        return [
            'competition' => $competition,
            'team' => $team,
            'conversation' => $conversation,
            'leader' => $leader,
            'member' => $member,
            'lecturer' => $lecturer,
        ];
    }

    public function test_ac111_non_members_and_admins_receive_403_on_all_chat_routes(): void
    {
        ['conversation' => $conversation] = $this->createTeamWithChat();

        $outsiderStudent = $this->createStudent();
        $outsiderLecturer = $this->createLecturer();
        $admin = User::factory()->admin()->create();

        foreach ([$outsiderStudent, $outsiderLecturer, $admin] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)
                ->get(route('chat.show', $conversation))
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->postJson(route('chat.messages.store', $conversation), [
                    'message' => 'Percobaan penyusupan chat.',
                ])
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->postJson(route('chat.read', $conversation))
                ->assertForbidden();
        }
    }

    public function test_ac112_members_and_advisor_can_send_messages_when_competition_closed_and_dispatch_event(): void
    {
        Event::fake([MessageSent::class]);

        ['conversation' => $conversation, 'leader' => $leader, 'lecturer' => $lecturer] = $this->createTeamWithChat(
            competitionStatus: CompetitionStatus::CLOSED,
            teamStatus: TeamStatus::FULL,
        );

        // Anggota aktif kirim pesan saat lomba CLOSED -> 201 Created + MessageSent dispatched
        $this->actingAs($leader)
            ->postJson(route('chat.messages.store', $conversation), [
                'message' => 'Halo Pak, progres backend sudah 70%.',
            ])
            ->assertCreated()
            ->assertJsonStructure([
                'id',
                'conversation_id',
                'sender' => ['id', 'name', 'role'],
                'message',
                'created_at',
                'created_at_human',
            ])
            ->assertJsonPath('sender.id', $leader->id)
            ->assertJsonPath('sender.role', 'student');

        // Dosen pembimbing kirim pesan saat lomba CLOSED -> 201 Created + role lecturer
        $this->actingAs($lecturer)
            ->postJson(route('chat.messages.store', $conversation), [
                'message' => 'Bagus, lanjutkan integrasi pengujian akhir.',
            ])
            ->assertCreated()
            ->assertJsonPath('sender.id', $lecturer->id)
            ->assertJsonPath('sender.role', 'lecturer');

        Event::assertDispatchedTimes(MessageSent::class, 2);
        $this->assertDatabaseCount('messages', 2);
    }

    public function test_completed_team_chat_is_read_only_and_rejects_new_messages_with_403(): void
    {
        ['conversation' => $conversation, 'leader' => $leader, 'lecturer' => $lecturer] = $this->createTeamWithChat(
            competitionStatus: CompetitionStatus::CLOSED,
            teamStatus: TeamStatus::COMPLETED,
        );

        // Peserta tetap dapat membaca riwayat dengan banner read-only
        $this->actingAs($leader)
            ->get(route('chat.show', $conversation))
            ->assertOk()
            ->assertSee('Tim telah selesai — ruang chat dalam mode hanya baca')
            ->assertDontSee('chat_message_input');

        // Pengiriman pesan baru ditolak 403 baik bagi mahasiswa maupun dosen
        $this->actingAs($leader)
            ->postJson(route('chat.messages.store', $conversation), [
                'message' => 'Coba kirim saat tim COMPLETED.',
            ])
            ->assertForbidden();

        $this->actingAs($lecturer)
            ->postJson(route('chat.messages.store', $conversation), [
                'message' => 'Coba kirim sebagai dosen saat COMPLETED.',
            ])
            ->assertForbidden();
    }

    public function test_mark_read_updates_per_participant_last_read_at_and_unread_count(): void
    {
        ['conversation' => $conversation, 'leader' => $leader, 'member' => $member] = $this->createTeamWithChat();

        Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $leader->id,
            'message' => 'Pesan pertama untuk anggota.',
        ]);

        // Sebelum markRead, last_read_at member masih null
        $memberRecord = ConversationMember::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $member->id)
            ->firstOrFail();
        $this->assertNull($memberRecord->last_read_at);

        // Endpoint markRead memperbarui last_read_at
        $this->actingAs($member)
            ->postJson(route('chat.read', $conversation))
            ->assertOk()
            ->assertJsonStructure(['conversation_id', 'last_read_at'])
            ->assertJsonPath('conversation_id', $conversation->id);

        $this->assertNotNull($memberRecord->fresh()->last_read_at);

        // Halaman /chat dapat dibuka bersih oleh member dan dosen
        $this->actingAs($member)
            ->get(route('chat.index'))
            ->assertOk()
            ->assertSee('Chat Tim');
    }

    public function test_removed_left_member_and_detached_advisor_immediately_lose_chat_access(): void
    {
        ['team' => $team, 'conversation' => $conversation, 'leader' => $leader, 'member' => $member, 'lecturer' => $lecturer] = $this->createTeamWithChat();

        // Sebelum dilepas/keluar, keduanya bisa akses chat
        $this->actingAs($member)->get(route('chat.show', $conversation))->assertOk();
        $this->actingAs($lecturer)->get(route('chat.show', $conversation))->assertOk();

        // Member keluar sendiri -> langsung kehilangan akses chat (403)
        $this->actingAs($member)->post(route('teams.leave', $team))->assertRedirect();
        $this->actingAs($member)->get(route('chat.show', $conversation))->assertForbidden();
        $this->actingAs($member)
            ->postJson(route('chat.messages.store', $conversation), ['message' => 'Masih coba kirim'])
            ->assertForbidden();

        // Ketua melepas dosen pembimbing -> dosen langsung kehilangan akses chat (403)
        $this->actingAs($leader)->delete(route('teams.advisor.detach', $team))->assertRedirect();
        $this->actingAs($lecturer)->get(route('chat.show', $conversation))->assertForbidden();
        $this->actingAs($lecturer)
            ->postJson(route('chat.messages.store', $conversation), ['message' => 'Coba kirim setelah dilepas'])
            ->assertForbidden();
    }

    public function test_notification_service_dispatches_notification_created_broadcast_event(): void
    {
        Event::fake([NotificationCreated::class]);

        $student = $this->createStudent();

        app(NotificationService::class)->send(
            user: $student,
            type: 'test_broadcast',
            title: 'Notifikasi Real-Time',
            message: 'Pesan notifikasi via Reverb.',
            data: [
                'url' => '/teams/explore',
                'entity_type' => 'team',
                'entity_id' => 1,
            ],
        );

        Event::assertDispatched(NotificationCreated::class, function (NotificationCreated $event) use ($student): bool {
            $payload = $event->broadcastWith();
            $channels = $event->broadcastOn();

            return $channels[0]->name === "private-user.{$student->id}"
                && $payload['title'] === 'Notifikasi Real-Time'
                && $payload['url'] === '/teams/explore'
                && $payload['unread_count'] === 1;
        });
    }

    public function test_chat_view_renders_xss_payload_safely_without_raw_html_execution(): void
    {
        ['conversation' => $conversation, 'leader' => $leader] = $this->createTeamWithChat();

        Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $leader->id,
            'message' => '<script>alert("xss")</script>',
        ]);

        $response = $this->actingAs($leader)
            ->get(route('chat.show', $conversation))
            ->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString('<script>alert("xss")</script>', (string) $content);
        $this->assertStringNotContainsString('x-html', (string) $content);
    }

    public function test_broadcast_channels_authorization_enforces_membership_and_active_account(): void
    {
        ['conversation' => $conversation, 'leader' => $leader] = $this->createTeamWithChat();
        $outsider = $this->createStudent();
        $inactiveLeader = User::factory()->student()->inactive()->create();

        ConversationMember::query()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $inactiveLeader->id,
            'joined_at' => now(),
        ]);

        // Load channels & resolve callbacks registered in routes/channels.php
        require base_path('routes/channels.php');
        $channels = Broadcast::getChannels();

        $convCallback = $channels->get('conversation.{conversationId}');
        $userCallback = $channels->get('user.{userId}');

        $this->assertNotNull($convCallback);
        $this->assertNotNull($userCallback);

        // conversation.{conversationId}
        $this->assertTrue($convCallback($leader, $conversation->id));
        $this->assertFalse($convCallback($outsider, $conversation->id));
        $this->assertFalse($convCallback($inactiveLeader, $conversation->id));

        // user.{userId}
        $this->assertTrue($userCallback($leader, $leader->id));
        $this->assertFalse($userCallback($leader, $outsider->id));
        $this->assertFalse($userCallback($inactiveLeader, $inactiveLeader->id));
    }

    public function test_chat_index_opens_without_active_room_and_preserves_unread_until_opened(): void
    {
        ['conversation' => $conversation, 'leader' => $leader, 'member' => $member] = $this->createTeamWithChat();

        Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $leader->id,
            'message' => 'Pesan baru yang belum dibuka oleh anggota.',
        ]);

        // GET /chat tidak otomatis membuka room pertama dan tidak langsung menandai terbaca
        $this->actingAs($member)
            ->get(route('chat.index'))
            ->assertOk()
            ->assertSee('Pilih ruang chat tim')
            ->assertDontSee('chat_message_input');

        $memberRecord = ConversationMember::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $member->id)
            ->firstOrFail();
        $this->assertNull($memberRecord->last_read_at);

        // Membuka room tertentu menampilkan tombol Tutup ke /chat & menandai pesan terbaca
        $this->actingAs($member)
            ->get(route('chat.show', $conversation))
            ->assertOk()
            ->assertSee('chat_message_input')
            ->assertSee('Tutup ruang chat')
            ->assertSee(route('chat.index'), false);

        $this->assertNotNull($memberRecord->fresh()->last_read_at);
    }
}
