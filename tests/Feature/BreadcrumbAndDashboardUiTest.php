<?php

namespace Tests\Feature;

use App\Enums\TeamStatus;
use App\Models\Competition;
use App\Models\LecturerProfile;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BreadcrumbAndDashboardUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_render_interactive_breadcrumbs_and_no_technical_spec_leaks(): void
    {
        $admin = User::factory()->admin()->create();
        $leader = User::factory()->student()->create();
        StudentProfile::factory()->for($leader)->create();

        $competition = Competition::factory()->open()->verified()->create(['created_by' => $admin->id]);
        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'status' => TeamStatus::OPEN,
        ]);
        TeamMember::factory()->leader()->for($team)->for($leader)->create();

        // Dashboard Admin
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Dashboard &amp; Laporan', false)
            ->assertDontSee('`OPEN`', false);

        // Detail Pengawasan Tim (3-level breadcrumb: Dashboard > Pengawasan Tim > Nama Tim)
        $this->actingAs($admin)
            ->get(route('admin.teams.show', $team))
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('href="'.route('admin.teams.index').'"', false)
            ->assertSee($team->name)
            ->assertDontSee('NFR-06', false)
            ->assertDontSee('DEC-10', false);

        // Tambah Pengguna (3-level breadcrumb: Dashboard > Manajemen Pengguna > Tambah Akun)
        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('href="'.route('admin.users.index').'"', false)
            ->assertSee('Tambah Akun')
            ->assertDontSee('DEC-05', false);

        // Riwayat Aktivitas
        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('Riwayat Aktivitas')
            ->assertDontSee('NFR-06', false);
    }

    public function test_student_and_lecturer_dashboards_and_subpages_render_breadcrumbs(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->for($student)->create(['profile_completion' => 85]);

        $lecturer = User::factory()->lecturer()->create();
        LecturerProfile::factory()->for($lecturer)->create();

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('aria-current="page"', false);

        // Fallback otomatis breadcrumb untuk halaman turunan mahasiswa
        $this->actingAs($student)
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('href="'.route('student.dashboard').'"', false)
            ->assertSee('Profil Saya');

        $this->actingAs($lecturer)
            ->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('Bersedia Membimbing');

        // Fallback otomatis breadcrumb untuk halaman turunan dosen
        $this->actingAs($lecturer)
            ->get(route('lecturer.requests.index'))
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('href="'.route('lecturer.dashboard').'"', false)
            ->assertSee('Pengajuan Bimbingan');
    }

    public function test_green_interactive_sidebar_renders_for_all_roles(): void
    {
        $studentReady = User::factory()->student()->create();
        StudentProfile::factory()->for($studentReady)->create(['profile_completion' => 85]);

        $studentIncomplete = User::factory()->student()->create();
        StudentProfile::factory()->for($studentIncomplete)->create(['profile_completion' => 45]);

        $lecturer = User::factory()->lecturer()->create();
        LecturerProfile::factory()->for($lecturer)->create();

        $admin = User::factory()->admin()->create();

        // Student with profile >= 70%
        $this->actingAs($studentReady)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('data-desktop-sidebar', false)
            ->assertSee('sidebar-surface', false)
            ->assertSee('toggleSidebar()', false)
            ->assertSee('aria-label="Navigasi Sidebar"', false)
            ->assertSee('role="tooltip"', false)
            ->assertSee('Portal Mahasiswa')
            ->assertSee('Kelengkapan Profil')
            ->assertSee('85%')
            ->assertSee('Profil siap untuk membuat &amp; bergabung tim.', false);

        // Student with profile < 70% (amber progress state)
        $this->actingAs($studentIncomplete)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('45%')
            ->assertSee('Lengkapi hingga 70% agar bisa bergabung tim.');

        // Lecturer
        $this->actingAs($lecturer)
            ->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('sidebar-surface', false)
            ->assertSee('Portal Dosen')
            ->assertSee('Pengajuan Bimbingan');

        // Admin
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('sidebar-surface', false)
            ->assertSee('Panel Admin')
            ->assertSee('Manajemen Kompetisi');
    }
}
