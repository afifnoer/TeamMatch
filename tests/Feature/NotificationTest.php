<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationTest extends TestCase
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

    public function test_notification_service_creates_structured_records_and_dispatches_async_job(): void
    {
        Queue::fake();

        $userA = $this->createStudent();
        $userB = $this->createStudent();

        /** @var NotificationService $service */
        $service = app(NotificationService::class);

        $notification = $service->send(
            user: $userA,
            type: 'invitation_received',
            title: 'Undangan Tim Baru',
            message: 'Kamu diundang ke Tim Garuda AI.',
            data: [
                'url' => '/recruitment?tab=invitations',
                'entity_type' => 'invitation',
                'entity_id' => 42,
            ],
        );

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'user_id' => $userA->id,
            'type' => 'invitation_received',
            'title' => 'Undangan Tim Baru',
        ]);
        $this->assertSame('/recruitment?tab=invitations', $notification->data['url']);
        $this->assertSame('invitation', $notification->data['entity_type']);
        $this->assertSame(42, $notification->data['entity_id']);

        $service->sendMany(
            users: [$userA, $userB],
            type: 'system_announcement',
            title: 'Info Sistem',
            message: 'Pesan massal.',
            async: true,
        );

        Queue::assertPushed(SendNotificationJob::class, static function (SendNotificationJob $job) use ($userA, $userB): bool {
            return $job->userIds === [$userA->id, $userB->id]
                && $job->type === 'system_announcement';
        });
    }

    public function test_user_can_list_mark_read_follow_and_mark_all_read(): void
    {
        $user = $this->createStudent();
        $otherUser = $this->createStudent();

        $notif1 = Notification::factory()->create([
            'user_id' => $user->id,
            'title' => 'Lamaran Diterima',
            'message' => 'Selamat bergabung!',
            'data' => ['url' => '/my-teams', 'entity_type' => 'team', 'entity_id' => 1],
            'read_at' => null,
        ]);
        $notif2 = Notification::factory()->create([
            'user_id' => $user->id,
            'title' => 'Undangan Masuk',
            'message' => 'Cek undangan baru.',
            'read_at' => null,
        ]);
        $otherNotif = Notification::factory()->create([
            'user_id' => $otherUser->id,
            'title' => 'Notifikasi Milik User Lain',
            'read_at' => null,
        ]);

        // Halaman daftar notifikasi hanya menampilkan milik sendiri
        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Lamaran Diterima')
            ->assertSee('Undangan Masuk')
            ->assertDontSee('Notifikasi Milik User Lain');

        // Mark read dengan follow=1 mengalihkan ke data['url']
        $this->actingAs($user)
            ->post(route('notifications.read', $notif1), ['follow' => 1])
            ->assertRedirect('/my-teams');
        $this->assertNotNull($notif1->fresh()->read_at);

        // Mark read JSON mengembalikan unread_count terbaru
        $this->actingAs($user)
            ->postJson(route('notifications.read', $notif2))
            ->assertOk()
            ->assertJson([
                'id' => $notif2->id,
                'unread_count' => 0,
            ]);
        $this->assertNotNull($notif2->fresh()->read_at);

        // Mark all read hanya menandai milik sendiri
        $notif3 = Notification::factory()->create(['user_id' => $user->id, 'read_at' => null]);
        $this->actingAs($user)
            ->from(route('notifications.index'))
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('success');

        $this->assertNotNull($notif3->fresh()->read_at);
        $this->assertNull($otherNotif->fresh()->read_at);
    }

    public function test_idor_ac121_user_cannot_mark_other_users_notification_as_read(): void
    {
        $userA = $this->createStudent();
        $userB = $this->createStudent();

        $notificationB = Notification::factory()->create([
            'user_id' => $userB->id,
            'title' => 'Notifikasi Privat B',
            'read_at' => null,
        ]);

        // AC-12.1: User A menerima 403 saat mencoba menandai notifikasi User B
        $this->actingAs($userA)
            ->post(route('notifications.read', $notificationB))
            ->assertForbidden();

        $this->actingAs($userA)
            ->postJson(route('notifications.read', $notificationB))
            ->assertForbidden();

        $this->assertNull($notificationB->fresh()->read_at);
    }
}
