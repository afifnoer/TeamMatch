<?php

namespace Tests\Feature\Database;

use App\Enums\AdvisingStatus;
use App\Enums\AvailabilityStatus;
use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\AdvisorRequest;
use App\Models\Competition;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Interest;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Models\LecturerProfile;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Recommendation;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\ProfileCompletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_comprehensive_end_to_end_data_and_is_idempotent(): void
    {
        $this->seed();

        $firstCounts = [
            'skills' => Skill::query()->count(),
            'interests' => Interest::query()->count(),
            'users' => User::query()->count(),
            'admins' => User::query()->where('role', UserRole::ADMIN->value)->count(),
            'lecturers' => User::query()->where('role', UserRole::LECTURER->value)->count(),
            'students' => User::query()->where('role', UserRole::STUDENT->value)->count(),
            'lecturer_profiles' => LecturerProfile::query()->count(),
            'student_profiles' => StudentProfile::query()->count(),
            'competitions' => Competition::query()->count(),
            'teams' => Team::query()->count(),
            'team_members' => TeamMember::query()->count(),
            'conversations' => Conversation::query()->count(),
            'conversation_members' => ConversationMember::query()->count(),
            'messages' => Message::query()->count(),
            'join_requests' => JoinRequest::query()->count(),
            'invitations' => Invitation::query()->count(),
            'advisor_requests' => AdvisorRequest::query()->count(),
            'recommendations' => Recommendation::query()->count(),
            'notifications' => Notification::query()->count(),
            'activity_logs' => ActivityLog::query()->count(),
        ];

        $this->assertSame(30, $firstCounts['skills']);
        $this->assertSame(15, $firstCounts['interests']);
        $this->assertSame(44, $firstCounts['users']);
        $this->assertSame(2, $firstCounts['admins']);
        $this->assertSame(12, $firstCounts['lecturers']);
        $this->assertSame(30, $firstCounts['students']);
        $this->assertSame(12, $firstCounts['lecturer_profiles']);
        $this->assertSame(30, $firstCounts['student_profiles']);
        $this->assertSame(20, $firstCounts['competitions']);
        $this->assertSame(20, $firstCounts['teams']);
        $this->assertGreaterThan(20, $firstCounts['team_members']);
        $this->assertSame(20, $firstCounts['conversations']);
        $this->assertGreaterThan(15, $firstCounts['messages']);
        $this->assertSame(17, $firstCounts['join_requests']);
        $this->assertSame(14, $firstCounts['invitations']);
        $this->assertSame(12, $firstCounts['advisor_requests']);
        $this->assertSame(20, $firstCounts['recommendations']);
        $this->assertSame(18, $firstCounts['notifications']);
        $this->assertGreaterThanOrEqual(4, $firstCounts['activity_logs']);

        // Jalankan ulang seluruh seeder: seluruh tabel wajib tetap identik (idempotent)
        $this->seed();

        $this->assertSame($firstCounts['skills'], Skill::query()->count());
        $this->assertSame($firstCounts['interests'], Interest::query()->count());
        $this->assertSame($firstCounts['users'], User::query()->count());
        $this->assertSame($firstCounts['competitions'], Competition::query()->count());
        $this->assertSame($firstCounts['teams'], Team::query()->count());
        $this->assertSame($firstCounts['team_members'], TeamMember::query()->count());
        $this->assertSame($firstCounts['conversations'], Conversation::query()->count());
        $this->assertSame($firstCounts['conversation_members'], ConversationMember::query()->count());
        $this->assertSame($firstCounts['messages'], Message::query()->count());
        $this->assertSame($firstCounts['join_requests'], JoinRequest::query()->count());
        $this->assertSame($firstCounts['invitations'], Invitation::query()->count());
        $this->assertSame($firstCounts['advisor_requests'], AdvisorRequest::query()->count());
        $this->assertSame($firstCounts['recommendations'], Recommendation::query()->count());
        $this->assertSame($firstCounts['notifications'], Notification::query()->count());
        $this->assertSame($firstCounts['activity_logs'], ActivityLog::query()->count());
    }

    public function test_seeded_data_respects_all_domain_invariants_and_business_rules(): void
    {
        $this->seed();

        $allowedProdi = config('teammatch.prodi_options', []);
        $allowedCompetitionTypes = config('teammatch.competition_types', []);
        $completionService = app(ProfileCompletionService::class);

        // Semua prodi mahasiswa & dosen valid sesuai opsi standar sistem
        foreach (StudentProfile::query()->with('user')->get() as $profile) {
            $this->assertContains($profile->prodi, $allowedProdi);
            $calculated = $completionService->calculate($profile->user);
            $this->assertSame(
                $calculated['percentage'],
                (int) $profile->profile_completion,
                "Profile completion {$profile->user->email} harus sinkron dengan ProfileCompletionService."
            );
        }

        foreach (LecturerProfile::query()->get() as $profile) {
            $this->assertContains($profile->prodi, $allowedProdi);
        }

        // Variasi profil mahasiswa: lengkap (>=70%), belum lengkap (<70%), NOT_AVAILABLE, dan non-aktif
        $this->assertGreaterThanOrEqual(2, StudentProfile::query()->where('profile_completion', '<', 70)->count());
        $this->assertGreaterThanOrEqual(1, StudentProfile::query()->where('availability_status', AvailabilityStatus::NOT_AVAILABLE->value)->count());
        $this->assertSame(2, User::query()->where('role', UserRole::STUDENT->value)->where('is_active', false)->count());

        // Variasi status dosen: AVAILABLE & FULL
        $this->assertSame(10, LecturerProfile::query()->where('advising_status', AdvisingStatus::AVAILABLE->value)->count());
        $this->assertSame(2, LecturerProfile::query()->where('advising_status', AdvisingStatus::FULL->value)->count());

        // Variasi kompetisi: OPEN verified, OPEN unverified, CLOSED, semua competition_type valid
        $this->assertSame(16, Competition::query()->where('status', CompetitionStatus::OPEN->value)->count());
        $this->assertSame(3, Competition::query()->where('status', CompetitionStatus::OPEN->value)->where('is_verified', false)->count());
        $this->assertSame(4, Competition::query()->where('status', CompetitionStatus::CLOSED->value)->count());

        foreach (Competition::query()->get() as $competition) {
            $this->assertContains($competition->competition_type, $allowedCompetitionTypes);
        }

        // Variasi status tim: OPEN, FULL, CLOSED, COMPLETED + konsistensi BR-02, BR-09, BR-20
        $this->assertSame(13, Team::query()->where('status', TeamStatus::OPEN->value)->count());
        $this->assertSame(2, Team::query()->where('status', TeamStatus::FULL->value)->count());
        $this->assertSame(2, Team::query()->where('status', TeamStatus::CLOSED->value)->count());
        $this->assertSame(3, Team::query()->where('status', TeamStatus::COMPLETED->value)->count());

        foreach (Team::query()->with(['activeMembers', 'conversation.members'])->get() as $team) {
            $activeUserIds = $team->activeMembers->pluck('user_id')->all();
            $chatUserIds = $team->conversation?->members->pluck('user_id')->all() ?? [];

            $this->assertContains($team->leader_id, $activeUserIds);
            foreach ($activeUserIds as $activeUserId) {
                $this->assertContains($activeUserId, $chatUserIds);
            }

            if ($team->advisor_id !== null) {
                $this->assertContains($team->advisor_id, $chatUserIds);
                $this->assertGreaterThanOrEqual($team->min_members, $team->activeMembers->count());
            }

            if ($team->status === TeamStatus::FULL) {
                $this->assertSame($team->max_members, $team->activeMembers->count());
            }
        }

        // Pending advisor requests mematuhi BR-17 & BR-18
        foreach (AdvisorRequest::query()->where('status', RequestStatus::PENDING->value)->with(['team.activeMembers', 'lecturer.lecturerProfile'])->get() as $request) {
            $this->assertNull($request->team->advisor_id);
            $this->assertGreaterThanOrEqual($request->team->min_members, $request->team->activeMembers->count());
            $this->assertSame(AdvisingStatus::AVAILABLE, $request->lecturer->lecturerProfile?->advising_status);
        }

        // Pending join requests & invitations mematuhi BR-01 (kandidat belum aktif di lomba yang sama)
        foreach (JoinRequest::query()->where('status', RequestStatus::PENDING->value)->with('team')->get() as $joinRequest) {
            $alreadyActive = TeamMember::query()
                ->where('user_id', $joinRequest->user_id)
                ->where('competition_id', $joinRequest->team->competition_id)
                ->where('status', TeamMemberStatus::ACTIVE->value)
                ->exists();
            $this->assertFalse($alreadyActive);
        }

        foreach (Invitation::query()->where('status', RequestStatus::PENDING->value)->with('team')->get() as $invitation) {
            $alreadyActive = TeamMember::query()
                ->where('user_id', $invitation->receiver_id)
                ->where('competition_id', $invitation->team->competition_id)
                ->where('status', TeamMemberStatus::ACTIVE->value)
                ->exists();
            $this->assertFalse($alreadyActive);
        }

        // Skor rekomendasi berada pada rentang valid 0..100 dengan 5 breakdown parameter
        foreach (Recommendation::query()->get() as $rec) {
            $this->assertGreaterThanOrEqual(0.0, $rec->score);
            $this->assertLessThanOrEqual(100.0, $rec->score);
            $this->assertEqualsCanonicalizing(
                ['skill', 'interest', 'availability', 'experience', 'prodi'],
                array_keys($rec->breakdown)
            );
            $this->assertNotEmpty($rec->explanation);
        }
    }
}
