<?php

namespace Tests\Feature\Database;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthProfileMigrationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_and_profile_tables_and_columns_exist_with_defaults(): void
    {
        $expectedTables = [
            'users',
            'student_profiles',
            'lecturer_profiles',
            'skills',
            'user_skills',
            'interests',
            'user_interests',
            'availabilities',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }

        $this->assertTrue(Schema::hasColumns('users', ['role', 'is_active', 'password_changed_at']));
        $this->assertTrue(Schema::hasColumns('student_profiles', [
            'user_id',
            'nim',
            'prodi',
            'semester',
            'bio',
            'photo',
            'availability_status',
            'availability_description',
            'experience',
            'portfolio_url',
            'profile_completion',
        ]));
        $this->assertTrue(Schema::hasColumns('lecturer_profiles', [
            'user_id',
            'prodi',
            'expertise',
            'advising_status',
            'bio',
        ]));
        $this->assertTrue(Schema::hasColumns('skills', ['name', 'category']));
        $this->assertTrue(Schema::hasColumns('user_skills', ['user_id', 'skill_id', 'level', 'created_at']));
        $this->assertTrue(Schema::hasColumns('interests', ['name']));
        $this->assertTrue(Schema::hasColumns('user_interests', ['user_id', 'interest_id', 'created_at']));
        $this->assertTrue(Schema::hasColumns('availabilities', ['user_id', 'day', 'start_time', 'end_time']));

        $user = User::factory()->create();
        $userRow = DB::table('users')->where('id', $user->id)->first();

        $this->assertSame('student', $userRow->role);
        $this->assertTrue((bool) $userRow->is_active);
        $this->assertNull($userRow->password_changed_at);

        DB::table('student_profiles')->insert([
            'user_id' => $user->id,
            'nim' => '2300018001',
            'prodi' => 'Informatika',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $profileRow = DB::table('student_profiles')->where('user_id', $user->id)->first();
        $this->assertSame('AVAILABLE', $profileRow->availability_status);
        $this->assertSame(0, (int) $profileRow->profile_completion);
    }

    public function test_availabilities_check_constraint_rejects_invalid_time_ranges(): void
    {
        $user = User::factory()->create();

        DB::table('availabilities')->insert([
            'user_id' => $user->id,
            'day' => 'MONDAY',
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertDatabaseCount('availabilities', 1);

        $this->assertQueryFailsWithConstraint(function () use ($user): void {
            DB::table('availabilities')->insert([
                'user_id' => $user->id,
                'day' => 'TUESDAY',
                'start_time' => '20:00:00',
                'end_time' => '18:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 'chk_availabilities_time_range');

        $this->assertQueryFailsWithConstraint(function () use ($user): void {
            DB::table('availabilities')->insert([
                'user_id' => $user->id,
                'day' => 'WEDNESDAY',
                'start_time' => '18:00:00',
                'end_time' => '18:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 'chk_availabilities_time_range');
    }

    public function test_unique_constraints_enforce_integrity_at_database_level(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        DB::table('student_profiles')->insert([
            'user_id' => $userA->id,
            'nim' => '2300018099',
            'prodi' => 'Informatika',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertQueryFailsWithConstraint(function () use ($userB): void {
            DB::table('student_profiles')->insert([
                'user_id' => $userB->id,
                'nim' => '2300018099',
                'prodi' => 'Sistem Informasi',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 'student_profiles_nim_unique');

        $skillId = DB::table('skills')->insertGetId([
            'name' => 'Laravel',
            'category' => 'Backend',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('user_skills')->insert([
            'user_id' => $userA->id,
            'skill_id' => $skillId,
            'level' => 'ADVANCED',
            'created_at' => now(),
        ]);

        $this->assertQueryFailsWithConstraint(function () use ($userA, $skillId): void {
            DB::table('user_skills')->insert([
                'user_id' => $userA->id,
                'skill_id' => $skillId,
                'level' => 'INTERMEDIATE',
                'created_at' => now(),
            ]);
        }, 'user_skills_user_id_skill_id_unique');
    }

    public function test_foreign_keys_cascade_on_user_delete(): void
    {
        $user = User::factory()->create();

        DB::table('student_profiles')->insert([
            'user_id' => $user->id,
            'nim' => '2300018123',
            'prodi' => 'Informatika',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $skillId = DB::table('skills')->insertGetId([
            'name' => 'PostgreSQL',
            'category' => 'Database',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $interestId = DB::table('interests')->insertGetId([
            'name' => 'Software Engineering',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('user_skills')->insert([
            'user_id' => $user->id,
            'skill_id' => $skillId,
            'level' => 'INTERMEDIATE',
            'created_at' => now(),
        ]);

        DB::table('user_interests')->insert([
            'user_id' => $user->id,
            'interest_id' => $interestId,
            'created_at' => now(),
        ]);

        DB::table('availabilities')->insert([
            'user_id' => $user->id,
            'day' => 'FRIDAY',
            'start_time' => '19:00:00',
            'end_time' => '21:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('users')->where('id', $user->id)->delete();

        $this->assertDatabaseCount('student_profiles', 0);
        $this->assertDatabaseCount('user_skills', 0);
        $this->assertDatabaseCount('user_interests', 0);
        $this->assertDatabaseCount('availabilities', 0);
    }

    /**
     * Jalankan query di dalam savepoint PostgreSQL agar kegagalan constraint
     * tidak menggagalkan seluruh transaksi RefreshDatabase.
     */
    private function assertQueryFailsWithConstraint(callable $callback, string $constraintName): void
    {
        try {
            DB::transaction($callback);

            $this->fail("Expected database constraint [{$constraintName}] to fail.");
        } catch (QueryException $exception) {
            $this->assertStringContainsString($constraintName, $exception->getMessage());
        }
    }
}
