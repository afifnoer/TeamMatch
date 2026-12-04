<?php

namespace Tests\Unit\Services;

use App\Enums\AvailabilityStatus;
use App\Enums\DayOfWeek;
use App\Enums\SkillLevel;
use App\Models\Availability;
use App\Models\Interest;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\ProfileCompletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileCompletionServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProfileCompletionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ProfileCompletionService;
    }

    public function test_returns_zero_when_student_profile_is_missing(): void
    {
        $user = User::factory()->student()->create();

        $result = $this->service->calculate($user);

        $this->assertSame(0, $result['percentage']);
        $this->assertFalse($result['is_completed']);
        $this->assertCount(8, $result['items']);
        $this->assertCount(8, $result['missing_items']);
    }

    public function test_calculates_exact_weights_for_basic_info_and_status_combinations(): void
    {
        $user = User::factory()->student()->create();
        $profile = StudentProfile::factory()->create([
            'user_id' => $user->id,
            'nim' => '2300018901',
            'prodi' => 'Teknik Informatika',
            'semester' => null,
            'bio' => null,
            'photo' => null,
            'availability_status' => AvailabilityStatus::AVAILABLE,
            'experience' => null,
            'portfolio_url' => null,
            'profile_completion' => 0,
        ]);

        // Tanpa semester: hanya availability_status (10%)
        $this->assertSame(10, $this->service->calculate($user)['percentage']);

        // Tambah semester valid -> basic_info (20%) + availability_status (10%) = 30%
        $profile->update(['semester' => 5]);
        $this->assertSame(30, $this->service->calculate($user)['percentage']);

        // Tambah 1 skill -> 30% + 25% = 55%
        $skill = Skill::factory()->create();
        $user->skills()->attach($skill->id, ['level' => SkillLevel::INTERMEDIATE->value]);
        $this->assertSame(55, $this->service->calculate($user)['percentage']);

        // Tambah jadwal -> 55% + 10% = 65% (masih < 70%)
        Availability::factory()->create([
            'user_id' => $user->id,
            'day' => DayOfWeek::MONDAY,
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
        ]);
        $result65 = $this->service->calculate($user);
        $this->assertSame(65, $result65['percentage']);
        $this->assertFalse($result65['is_completed']);

        // Tambah experience (5%) -> 70% (tepat memenuhi ambang 70%)
        $profile->update(['experience' => 'Finalis Hackathon 2025']);
        $result70 = $this->service->calculate($user);
        $this->assertSame(70, $result70['percentage']);
        $this->assertTrue($result70['is_completed']);
    }

    public function test_four_core_components_yield_exact_75_percent(): void
    {
        $user = User::factory()->student()->create();
        StudentProfile::factory()->create([
            'user_id' => $user->id,
            'nim' => '2300018902',
            'prodi' => 'Sistem Informasi',
            'semester' => 4,
            'bio' => null,
            'photo' => null,
            'availability_status' => AvailabilityStatus::AVAILABLE,
            'experience' => null,
            'portfolio_url' => null,
        ]);

        $skill = Skill::factory()->create();
        $interest = Interest::factory()->create();
        $user->skills()->attach($skill->id, ['level' => SkillLevel::BEGINNER->value]);
        $user->interests()->attach($interest->id);

        // 20 (basic) + 25 (skills) + 20 (interests) + 10 (availability_status) = 75%
        $result = $this->service->calculate($user);
        $this->assertSame(75, $result['percentage']);
        $this->assertTrue($result['is_completed']);
    }

    public function test_bio_and_photo_each_contribute_half_and_full_profile_reaches_100(): void
    {
        $user = User::factory()->student()->create();
        $profile = StudentProfile::factory()->create([
            'user_id' => $user->id,
            'nim' => '2300018903',
            'prodi' => 'Ilmu Komputer',
            'semester' => 6,
            'bio' => null,
            'photo' => null,
            'availability_status' => AvailabilityStatus::LIMITED,
            'experience' => null,
            'portfolio_url' => null,
        ]);

        $skill = Skill::factory()->create();
        $interest = Interest::factory()->create();
        $user->skills()->attach($skill->id, ['level' => SkillLevel::ADVANCED->value]);
        $user->interests()->attach($interest->id);

        // 75% + bio saja (2.5%) -> dibulatkan jadi 78%
        $profile->update(['bio' => 'Backend developer Laravel.']);
        $this->assertSame(78, $this->service->calculate($user)['percentage']);

        // 75% + foto saja (2.5%) -> dibulatkan jadi 78%
        $profile->update(['bio' => null, 'photo' => 'avatars/test-uuid.jpg']);
        $this->assertSame(78, $this->service->calculate($user)['percentage']);

        // 75% + bio (2.5%) + foto (2.5%) = 80%
        $profile->update(['bio' => 'Backend developer Laravel.']);
        $this->assertSame(80, $this->service->calculate($user)['percentage']);

        // URL non-http(s) tidak dihitung valid
        $profile->update(['portfolio_url' => 'javascript:alert(1)']);
        $this->assertSame(80, $this->service->calculate($user)['percentage']);

        // Lengkapi jadwal (10%) + pengalaman (5%) + portofolio valid (5%) = 100%
        Availability::factory()->create([
            'user_id' => $user->id,
            'day' => DayOfWeek::WEDNESDAY,
            'start_time' => '19:00:00',
            'end_time' => '21:00:00',
        ]);
        $profile->update([
            'experience' => 'Juara 1 GEMASTIK 2025',
            'portfolio_url' => 'https://github.com/student-demo',
        ]);

        $savedPercentage = $this->service->recalculateAndSave($user);

        $this->assertSame(100, $savedPercentage);
        $this->assertSame(100, $profile->fresh()->profile_completion);
        $this->assertEmpty($this->service->calculate($user)['missing_items']);
    }
}
