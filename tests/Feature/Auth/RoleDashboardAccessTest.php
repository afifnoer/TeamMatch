<?php

namespace Tests\Feature\Auth;

use App\Models\LecturerProfile;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleDashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_redirector_routes_each_role_and_renders_exact_sidebar_menus(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->create(['user_id' => $student->id, 'profile_completion' => 45]);

        $lecturer = User::factory()->lecturer()->create();
        LecturerProfile::factory()->create(['user_id' => $lecturer->id]);

        $admin = User::factory()->admin()->create();

        // Student redirect + 7 menu Mahasiswa (PRD §6.12)
        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertRedirect(route('student.dashboard'));

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Portal Mahasiswa')
            ->assertSee('Dashboard')
            ->assertSee('Kompetisi')
            ->assertSee('Cari Tim')
            ->assertSee('Tim Saya')
            ->assertSee('Rekrutmen')
            ->assertSee('Chat Tim')
            ->assertSee('Profil Saya')
            ->assertSee('45%');

        // Lecturer redirect + 6 menu Dosen (PRD §6.12)
        $this->actingAs($lecturer)
            ->get(route('dashboard'))
            ->assertRedirect(route('lecturer.dashboard'));

        $this->actingAs($lecturer)
            ->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('Portal Dosen')
            ->assertSee('Dashboard')
            ->assertSee('Pengajuan Bimbingan')
            ->assertSee('Tim Bimbingan')
            ->assertSee('Chat Tim')
            ->assertSee('Kompetisi')
            ->assertSee('Profil Dosen');

        // Admin redirect + 6 menu Admin (PRD §6.12)
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Panel Admin')
            ->assertSee('Dashboard &amp; Laporan', false)
            ->assertSee('Manajemen Kompetisi')
            ->assertSee('Pengawasan Tim')
            ->assertSee('Manajemen Pengguna')
            ->assertSee('Data Master')
            ->assertSee('Riwayat Aktivitas');
    }

    public function test_cross_role_dashboard_access_returns_403_forbidden(): void
    {
        $student = User::factory()->student()->create();
        $lecturer = User::factory()->lecturer()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($student)->get(route('lecturer.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();

        $this->actingAs($lecturer)->get(route('student.dashboard'))->assertForbidden();
        $this->actingAs($lecturer)->get(route('admin.dashboard'))->assertForbidden();

        $this->actingAs($admin)->get(route('student.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('lecturer.dashboard'))->assertForbidden();
    }

    public function test_profile_completed_middleware_blocks_below_70_and_allows_70_or_above(): void
    {
        Route::middleware(['web', 'auth', 'active', 'role:student', 'profile.completed'])
            ->get('/_test/profile-guarded', fn () => response('allowed'));

        $incompleteStudent = User::factory()->student()->create();
        StudentProfile::factory()->create([
            'user_id' => $incompleteStudent->id,
            'profile_completion' => 65,
        ]);

        $completeStudent = User::factory()->student()->create();
        StudentProfile::factory()->create([
            'user_id' => $completeStudent->id,
            'profile_completion' => 70,
        ]);

        $this->actingAs($incompleteStudent)
            ->get('/_test/profile-guarded')
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('warning');

        $this->actingAs($completeStudent)
            ->get('/_test/profile-guarded')
            ->assertOk()
            ->assertSee('allowed');
    }
}
