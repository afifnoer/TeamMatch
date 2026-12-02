<?php

namespace Tests\Feature\Models;

use App\Contracts\RecommendationEngineInterface;
use App\Enums\AdvisingStatus;
use App\Enums\AvailabilityStatus;
use App\Enums\CompetitionStatus;
use App\Enums\DayOfWeek;
use App\Enums\RequestStatus;
use App\Enums\SkillLevel;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\AdvisorRequest;
use App\Models\Availability;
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
use App\Models\TeamAvailability;
use App\Models\TeamInterest;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\TeamRequirementSkill;
use App\Models\User;
use App\Models\UserInterest;
use App\Models\UserSkill;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use ReflectionMethod;
use Tests\TestCase;

class ModelsRelationsAndImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_twenty_four_models_define_explicit_fillable_and_config_options(): void
    {
        $models = [
            User::class,
            StudentProfile::class,
            LecturerProfile::class,
            Skill::class,
            UserSkill::class,
            Interest::class,
            UserInterest::class,
            Availability::class,
            Competition::class,
            Team::class,
            TeamRequirement::class,
            TeamMember::class,
            TeamRequirementSkill::class,
            TeamInterest::class,
            TeamAvailability::class,
            JoinRequest::class,
            Invitation::class,
            AdvisorRequest::class,
            Recommendation::class,
            Notification::class,
            Conversation::class,
            ConversationMember::class,
            Message::class,
            ActivityLog::class,
        ];

        $this->assertCount(24, $models);

        foreach ($models as $modelClass) {
            $instance = new $modelClass;
            $this->assertNotEmpty($instance->getFillable(), "Model [{$modelClass}] must define explicit \$fillable.");
            $this->assertNotSame([], $instance->getGuarded(), "Model [{$modelClass}] must not use \$guarded = [].");
        }

        $this->assertContains(MustVerifyEmail::class, class_implements(User::class));
        $this->assertSame('Senin', DayOfWeek::MONDAY->label());
        $this->assertCount(7, DayOfWeek::values());
        $this->assertNotEmpty(config('teammatch.prodi_options'));
        $this->assertNotEmpty(config('teammatch.competition_types'));

        // DEC-06: RecommendationEngineInterface memakai Eloquent Model Binding
        $modeA = new ReflectionMethod(RecommendationEngineInterface::class, 'recommendTeamsForStudent');
        $modeB = new ReflectionMethod(RecommendationEngineInterface::class, 'recommendStudentsForTeam');
        $this->assertSame(Competition::class, $modeA->getParameters()[1]->getType()?->getName());
        $this->assertSame(Team::class, $modeB->getParameters()[0]->getType()?->getName());
    }

    public function test_eloquent_relationships_and_casts_work_across_all_domain_entities(): void
    {
        $student = User::factory()->create(['role' => UserRole::STUDENT, 'is_active' => true]);
        $candidate = User::factory()->create(['role' => UserRole::STUDENT, 'is_active' => true]);
        $lecturer = User::factory()->create(['role' => UserRole::LECTURER, 'is_active' => true]);

        $this->assertTrue($student->isStudent());
        $this->assertTrue($lecturer->isLecturer());

        $studentProfile = StudentProfile::create([
            'user_id' => $student->id,
            'nim' => '2300018501',
            'prodi' => 'Teknik Informatika',
            'semester' => 5,
            'availability_status' => AvailabilityStatus::AVAILABLE,
            'profile_completion' => 75,
        ]);

        $lecturerProfile = LecturerProfile::create([
            'user_id' => $lecturer->id,
            'prodi' => 'Teknik Informatika',
            'expertise' => 'Artificial Intelligence, Software Engineering',
            'advising_status' => AdvisingStatus::AVAILABLE,
        ]);

        $skill = Skill::create(['name' => 'Laravel', 'category' => 'Backend']);
        $interest = Interest::create(['name' => 'Artificial Intelligence']);

        $student->skills()->attach($skill->id, ['level' => SkillLevel::ADVANCED->value]);
        $student->interests()->attach($interest->id);

        $availability = Availability::create([
            'user_id' => $student->id,
            'day' => DayOfWeek::MONDAY,
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
        ]);

        $competition = Competition::create([
            'created_by' => $lecturer->id,
            'name' => 'GEMASTIK 2026',
            'normalized_name' => 'gemastik 2026',
            'organizer' => 'Puspresnas',
            'description' => 'Lomba TIK Mahasiswa',
            'competition_type' => 'Nasional',
            'registration_end' => now()->addDays(14),
            'is_verified' => true,
            'status' => CompetitionStatus::OPEN,
        ]);

        $team = Team::create([
            'competition_id' => $competition->id,
            'leader_id' => $student->id,
            'advisor_id' => $lecturer->id,
            'name' => 'Tim Garuda AI',
            'description' => 'Tim pengembangan AI.',
            'min_members' => 2,
            'max_members' => 4,
            'status' => TeamStatus::OPEN,
        ]);

        $requirement = TeamRequirement::create([
            'team_id' => $team->id,
            'role_name' => 'Backend Developer',
            'quota' => 1,
        ]);
        $requirement->skills()->attach($skill->id);
        $team->interests()->attach($interest->id);

        TeamAvailability::create([
            'team_id' => $team->id,
            'day' => DayOfWeek::MONDAY,
            'start_time' => '19:00:00',
            'end_time' => '21:00:00',
        ]);

        $member = TeamMember::create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $student->id,
            'team_requirement_id' => $requirement->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
            'joined_at' => now(),
        ]);

        $joinRequest = JoinRequest::create([
            'team_id' => $team->id,
            'user_id' => $candidate->id,
            'team_requirement_id' => $requirement->id,
            'role_name' => 'Backend Developer',
            'status' => RequestStatus::PENDING,
        ]);

        $invitation = Invitation::create([
            'team_id' => $team->id,
            'sender_id' => $student->id,
            'receiver_id' => $candidate->id,
            'team_requirement_id' => $requirement->id,
            'role_name' => 'Backend Developer',
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDays(3),
        ]);

        $advisorRequest = AdvisorRequest::create([
            'team_id' => $team->id,
            'sender_id' => $student->id,
            'lecturer_id' => $lecturer->id,
            'message' => 'Mohon membimbing tim kami.',
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDays(3),
        ]);

        $recommendation = Recommendation::create([
            'request_user_id' => $candidate->id,
            'team_id' => $team->id,
            'candidate_user_id' => null,
            'competition_id' => $competition->id,
            'score' => 87.50,
            'mode' => 'rule_based',
            'breakdown' => ['skill' => 90, 'interest' => 100, 'availability' => 75, 'experience' => 50, 'prodi' => 100],
            'explanation' => ['Skill cocok dengan posisi Backend Developer'],
            'algorithm_version' => 'rule_v1.0',
        ]);

        $notification = Notification::create([
            'user_id' => $candidate->id,
            'type' => 'invitation_received',
            'title' => 'Undangan Tim Baru',
            'message' => 'Anda diundang ke Tim Garuda AI.',
            'data' => ['url' => '/student/recruitment', 'entity_type' => 'invitation', 'entity_id' => $invitation->id],
        ]);

        $conversation = Conversation::create([
            'competition_id' => $competition->id,
            'team_id' => $team->id,
        ]);

        ConversationMember::create([
            'conversation_id' => $conversation->id,
            'user_id' => $student->id,
            'joined_at' => now(),
            'last_read_at' => now(),
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $student->id,
            'message' => 'Selamat datang di ruang chat tim!',
        ]);

        // Assert bidirectional relations & casts
        $this->assertSame($studentProfile->id, $student->studentProfile->id);
        $this->assertSame(AvailabilityStatus::AVAILABLE, $student->studentProfile->availability_status);
        $this->assertSame($lecturerProfile->id, $lecturer->lecturerProfile->id);
        $this->assertSame(AdvisingStatus::AVAILABLE, $lecturer->lecturerProfile->advising_status);
        $this->assertSame(SkillLevel::ADVANCED, $student->skills->first()->pivot->level);
        $this->assertSame(DayOfWeek::MONDAY, $availability->fresh()->day);
        $this->assertSame(CompetitionStatus::OPEN, $competition->fresh()->status);
        $this->assertSame(TeamStatus::OPEN, $team->fresh()->status);
        $this->assertSame(1, $team->activeMembers()->count());
        $this->assertSame($requirement->id, $member->requirement->id);
        $this->assertSame(RequestStatus::PENDING, $joinRequest->fresh()->status);
        $this->assertSame(RequestStatus::PENDING, $invitation->fresh()->status);
        $this->assertSame(RequestStatus::PENDING, $advisorRequest->fresh()->status);
        $this->assertSame(87.5, $recommendation->fresh()->score);
        $this->assertSame(90, $recommendation->fresh()->breakdown['skill']);
        $this->assertSame($notification->id, $candidate->appNotifications()->first()->id);
        $this->assertSame('invitation', $notification->fresh()->data['entity_type']);
        $this->assertSame($conversation->id, $team->conversation->id);
        $this->assertSame($message->id, $conversation->messages()->first()->id);
        $this->assertCount(1, $conversation->participants);
    }

    public function test_activity_log_is_immutable_on_update_and_delete(): void
    {
        $user = User::factory()->create();

        $log = ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'team.created',
            'model_type' => Team::class,
            'model_id' => 1,
            'old_values' => null,
            'new_values' => ['name' => 'Tim Garuda AI'],
            'ip_address' => '127.0.0.1',
        ]);

        $this->assertSame('Tim Garuda AI', $log->fresh()->new_values['name']);

        try {
            $log->update(['action' => 'tampered']);
            $this->fail('Expected LogicException when updating immutable ActivityLog.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Expected LogicException when deleting immutable ActivityLog.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        $this->assertDatabaseHas('activity_logs', [
            'id' => $log->id,
            'action' => 'team.created',
        ]);
    }
}
