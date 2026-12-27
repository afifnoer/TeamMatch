<?php

use App\Http\Controllers\Admin\ActivityLogController as AdminActivityLogController;
use App\Http\Controllers\Admin\CompetitionController as AdminCompetitionController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\InterestController as AdminInterestController;
use App\Http\Controllers\Admin\MasterDataController as AdminMasterDataController;
use App\Http\Controllers\Admin\SkillController as AdminSkillController;
use App\Http\Controllers\Admin\TeamController as AdminTeamController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AdvisorRequestController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\JoinRequestController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Lecturer\AdvisorController as LecturerAdvisorController;
use App\Http\Controllers\Lecturer\DashboardController as LecturerDashboardController;
use App\Http\Controllers\Lecturer\ProfileController as LecturerProfileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\ExploreTeamController;
use App\Http\Controllers\Student\ProfileAttributeController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\RecruitmentPageController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Controllers\TeamRequirementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Landing Page (Fase 0 & Fase 1)
|--------------------------------------------------------------------------
*/
Route::get('/', [LandingController::class, 'index'])->name('landing');

/*
|--------------------------------------------------------------------------
| Autentikasi, Verifikasi Email & Reset Password (Fase 2 — ROUTES_CONTRACT §2.2)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:auth')
        ->name('register.store');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:auth')
        ->name('login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendOtp'])
        ->middleware('throttle:otp-send')
        ->name('password.email');

    Route::get('/forgot-password/verify-otp', [PasswordResetController::class, 'verifyOtpForm'])
        ->name('password.otp.form');
    Route::post('/forgot-password/verify-otp', [PasswordResetController::class, 'verifyOtp'])
        ->middleware('throttle:otp-verify')
        ->name('password.otp.verify');
    Route::post('/forgot-password/resend-otp', [PasswordResetController::class, 'resendOtp'])
        ->middleware('throttle:otp-send')
        ->name('password.otp.resend');

    Route::get('/reset-password', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:auth')
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware('active')->group(function (): void {
        Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
        Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
            ->middleware(['signed', 'throttle:6,1'])
            ->name('verification.verify');
        Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
            ->middleware('throttle:auth')
            ->name('verification.send');
    });
});

/*
|--------------------------------------------------------------------------
| Dashboard Redirector & Dashboard Awal per Peran (Fase 2 — ROUTES_CONTRACT §2.3)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');
    Route::get('/avatars/{user}', [AvatarController::class, 'show'])->name('avatars.show');

    Route::middleware('role:student')->group(function (): void {
        Route::get('/student/dashboard', [StudentDashboardController::class, 'index'])
            ->name('student.dashboard');

        Route::get('/student/profile', [StudentProfileController::class, 'edit'])
            ->name('student.profile.edit');
        Route::put('/student/profile', [StudentProfileController::class, 'update'])
            ->name('student.profile.update');
        Route::post('/student/profile/photo', [StudentProfileController::class, 'uploadPhoto'])
            ->middleware('throttle:uploads')
            ->name('student.profile.photo.store');
        Route::delete('/student/profile/photo', [StudentProfileController::class, 'deletePhoto'])
            ->name('student.profile.photo.destroy');

        Route::put('/student/profile/skills', [ProfileAttributeController::class, 'syncSkills'])
            ->name('student.profile.skills.sync');
        Route::put('/student/profile/interests', [ProfileAttributeController::class, 'syncInterests'])
            ->name('student.profile.interests.sync');
        Route::put('/student/profile/availabilities', [ProfileAttributeController::class, 'syncAvailabilities'])
            ->name('student.profile.availabilities.sync');

        /*
        |--------------------------------------------------------------------------
        | Eksplorasi Tim & Rekomendasi Mode A (Fase 7 — TASK-039, ROUTES_CONTRACT §2.6)
        |--------------------------------------------------------------------------
        */
        Route::get('/teams/explore', [ExploreTeamController::class, 'index'])
            ->name('teams.explore');

        /*
        |--------------------------------------------------------------------------
        | Tim Saya & Manajemen Tim (Fase 5 — TASK-027 & TASK-028, ROUTES_CONTRACT §2.7)
        |--------------------------------------------------------------------------
        */
        Route::get('/my-teams', [TeamController::class, 'myTeams'])
            ->name('teams.my');

        Route::middleware(['verified', 'profile.completed'])->group(function (): void {
            Route::get('/teams/create', [TeamController::class, 'create'])
                ->name('teams.create');
            Route::post('/teams', [TeamController::class, 'store'])
                ->name('teams.store');
        });

        Route::get('/teams/{team}', [TeamController::class, 'show'])
            ->whereNumber('team')
            ->name('teams.show');

        Route::middleware('verified')->group(function (): void {
            Route::put('/teams/{team}', [TeamController::class, 'update'])
                ->whereNumber('team')
                ->name('teams.update');
            Route::patch('/teams/{team}/status', [TeamController::class, 'updateStatus'])
                ->whereNumber('team')
                ->name('teams.status.update');
            Route::delete('/teams/{team}', [TeamController::class, 'destroy'])
                ->whereNumber('team')
                ->name('teams.destroy');

            Route::post('/teams/{team}/requirements', [TeamRequirementController::class, 'store'])
                ->whereNumber('team')
                ->name('teams.requirements.store');
            Route::put('/teams/{team}/requirements/{requirement}', [TeamRequirementController::class, 'update'])
                ->whereNumber(['team', 'requirement'])
                ->name('teams.requirements.update');
            Route::delete('/teams/{team}/requirements/{requirement}', [TeamRequirementController::class, 'destroy'])
                ->whereNumber(['team', 'requirement'])
                ->name('teams.requirements.destroy');

            Route::delete('/teams/{team}/members/{user}', [TeamMemberController::class, 'remove'])
                ->whereNumber(['team', 'user'])
                ->name('teams.members.remove');
            Route::post('/teams/{team}/leave', [TeamMemberController::class, 'leave'])
                ->whereNumber('team')
                ->name('teams.leave');
            Route::post('/teams/{team}/transfer-leader', [TeamMemberController::class, 'transferLeader'])
                ->whereNumber('team')
                ->name('teams.transfer-leader');
        });

        /*
        |--------------------------------------------------------------------------
        | Rekrutmen Anggota: Join Request & Invitation (Fase 6 — ROUTES_CONTRACT §2.8)
        |--------------------------------------------------------------------------
        */
        Route::get('/recruitment', [RecruitmentPageController::class, 'index'])
            ->name('recruitment.index');

        Route::middleware(['verified', 'profile.completed'])->group(function (): void {
            Route::post('/teams/{team}/join-requests', [JoinRequestController::class, 'store'])
                ->whereNumber('team')
                ->middleware('throttle:recruitment')
                ->name('join-requests.store');
            Route::post('/invitations/{invitation}/accept', [InvitationController::class, 'accept'])
                ->whereNumber('invitation')
                ->name('invitations.accept');
        });

        Route::middleware('verified')->group(function (): void {
            Route::post('/join-requests/{joinRequest}/accept', [JoinRequestController::class, 'accept'])
                ->whereNumber('joinRequest')
                ->name('join-requests.accept');
            Route::post('/join-requests/{joinRequest}/reject', [JoinRequestController::class, 'reject'])
                ->whereNumber('joinRequest')
                ->name('join-requests.reject');
            Route::post('/join-requests/{joinRequest}/cancel', [JoinRequestController::class, 'cancel'])
                ->whereNumber('joinRequest')
                ->name('join-requests.cancel');

            Route::post('/teams/{team}/invitations', [InvitationController::class, 'store'])
                ->whereNumber('team')
                ->middleware('throttle:recruitment')
                ->name('invitations.store');
            Route::post('/invitations/{invitation}/reject', [InvitationController::class, 'reject'])
                ->whereNumber('invitation')
                ->name('invitations.reject');
            Route::post('/invitations/{invitation}/cancel', [InvitationController::class, 'cancel'])
                ->whereNumber('invitation')
                ->name('invitations.cancel');

            /*
            |--------------------------------------------------------------------------
            | Pengajuan & Pelepasan Dosen Pembimbing oleh Ketua Tim (Fase 8 — ROUTES_CONTRACT §2.9)
            |--------------------------------------------------------------------------
            */
            Route::post('/teams/{team}/advisor-requests', [AdvisorRequestController::class, 'store'])
                ->whereNumber('team')
                ->middleware('throttle:recruitment')
                ->name('advisor-requests.store');
            Route::post('/advisor-requests/{advisorRequest}/cancel', [AdvisorRequestController::class, 'cancel'])
                ->whereNumber('advisorRequest')
                ->name('advisor-requests.cancel');
            Route::delete('/teams/{team}/advisor', [AdvisorRequestController::class, 'detachByLeader'])
                ->whereNumber('team')
                ->name('teams.advisor.detach');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Ruang Chat Tim Real-Time (Fase 9 — ROUTES_CONTRACT §2.10)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:student,lecturer')->group(function (): void {
        Route::get('/chat', [ChatController::class, 'index'])
            ->name('chat.index');
        Route::get('/chat/{conversation}', [ChatController::class, 'show'])
            ->whereNumber('conversation')
            ->name('chat.show');
        Route::post('/chat/{conversation}/messages', [ChatController::class, 'storeMessage'])
            ->whereNumber('conversation')
            ->middleware('throttle:chat')
            ->name('chat.messages.store');
        Route::post('/chat/{conversation}/read', [ChatController::class, 'markRead'])
            ->whereNumber('conversation')
            ->name('chat.read');
    });

    /*
    |--------------------------------------------------------------------------
    | Notifikasi Sistem (Fase 6 — ROUTES_CONTRACT §2.10)
    |--------------------------------------------------------------------------
    */
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->whereNumber('notification')
        ->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');

    /*
    |--------------------------------------------------------------------------
    | Detail Tim Publik Non-Anggota Tanpa PII (Fase 5 — TASK-030, ROUTES_CONTRACT §2.6)
    |--------------------------------------------------------------------------
    */
    Route::get('/teams/{team}/public', [ExploreTeamController::class, 'show'])
        ->whereNumber('team')
        ->name('teams.public.show');

    /*
    |--------------------------------------------------------------------------
    | Portal Dosen Pembimbing (Fase 8 — ROUTES_CONTRACT §2.9)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:lecturer')->group(function (): void {
        Route::get('/lecturer/dashboard', [LecturerDashboardController::class, 'index'])
            ->name('lecturer.dashboard');
        Route::get('/lecturer/profile', [LecturerProfileController::class, 'edit'])
            ->name('lecturer.profile.edit');
        Route::get('/lecturer/advisor-requests', [LecturerAdvisorController::class, 'requests'])
            ->name('lecturer.requests.index');
        Route::get('/lecturer/teams', [LecturerAdvisorController::class, 'teams'])
            ->name('lecturer.teams.index');
        Route::get('/lecturer/teams/{team}', [LecturerAdvisorController::class, 'showTeam'])
            ->whereNumber('team')
            ->name('lecturer.teams.show');

        Route::middleware('verified')->group(function (): void {
            Route::put('/lecturer/profile', [LecturerProfileController::class, 'update'])
                ->name('lecturer.profile.update');
            Route::post('/advisor-requests/{advisorRequest}/accept', [AdvisorRequestController::class, 'accept'])
                ->whereNumber('advisorRequest')
                ->name('advisor-requests.accept');
            Route::post('/advisor-requests/{advisorRequest}/reject', [AdvisorRequestController::class, 'reject'])
                ->whereNumber('advisorRequest')
                ->name('advisor-requests.reject');
            Route::post('/lecturer/teams/{team}/resign', [AdvisorRequestController::class, 'resignByLecturer'])
                ->whereNumber('team')
                ->name('lecturer.teams.resign');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Panel Admin (Fase 10 — ROUTES_CONTRACT §2.11)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        // Moderasi Kompetisi
        Route::get('/competitions', [AdminCompetitionController::class, 'index'])
            ->name('competitions.index');
        Route::patch('/competitions/{competition}/verify', [AdminCompetitionController::class, 'verify'])
            ->whereNumber('competition')
            ->name('competitions.verify');
        Route::patch('/competitions/{competition}/extend', [AdminCompetitionController::class, 'extend'])
            ->whereNumber('competition')
            ->name('competitions.extend');
        Route::patch('/competitions/{competition}/close', [AdminCompetitionController::class, 'close'])
            ->whereNumber('competition')
            ->name('competitions.close');

        // Pengawasan & Intervensi Darurat Tim
        Route::get('/teams', [AdminTeamController::class, 'index'])
            ->name('teams.index');
        Route::get('/teams/{team}', [AdminTeamController::class, 'show'])
            ->whereNumber('team')
            ->name('teams.show');
        Route::delete('/teams/{team}/members/{user}', [AdminTeamController::class, 'removeMember'])
            ->whereNumber(['team', 'user'])
            ->name('teams.members.remove');
        Route::delete('/teams/{team}/advisor', [AdminTeamController::class, 'detachAdvisor'])
            ->whereNumber('team')
            ->name('teams.advisor.detach');
        Route::delete('/teams/{team}', [AdminTeamController::class, 'destroy'])
            ->whereNumber('team')
            ->name('teams.destroy');

        // Manajemen Pengguna (tanpa hard-delete user — DEC-19)
        Route::get('/users', [AdminUserController::class, 'index'])
            ->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])
            ->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])
            ->name('users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])
            ->whereNumber('user')
            ->name('users.update');
        Route::patch('/users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])
            ->whereNumber('user')
            ->name('users.toggle-active');

        // Data Master: Skills & Interests
        Route::get('/master', [AdminMasterDataController::class, 'index'])
            ->name('master.index');
        Route::post('/master/skills', [AdminSkillController::class, 'store'])
            ->name('master.skills.store');
        Route::put('/master/skills/{skill}', [AdminSkillController::class, 'update'])
            ->whereNumber('skill')
            ->name('master.skills.update');
        Route::delete('/master/skills/{skill}', [AdminSkillController::class, 'destroy'])
            ->whereNumber('skill')
            ->name('master.skills.destroy');
        Route::post('/master/interests', [AdminInterestController::class, 'store'])
            ->name('master.interests.store');
        Route::put('/master/interests/{interest}', [AdminInterestController::class, 'update'])
            ->whereNumber('interest')
            ->name('master.interests.update');
        Route::delete('/master/interests/{interest}', [AdminInterestController::class, 'destroy'])
            ->whereNumber('interest')
            ->name('master.interests.destroy');

        // Riwayat Aktivitas / Audit Log (Read-Only)
        Route::get('/activity-logs', [AdminActivityLogController::class, 'index'])
            ->name('activity-logs.index');
    });

    /*
    |--------------------------------------------------------------------------
    | Katalog, Saran Live Anti-Duplikat & Detail Kompetisi (Fase 4 — ROUTES_CONTRACT §2.5)
    |--------------------------------------------------------------------------
    */
    Route::get('/competitions', [CompetitionController::class, 'index'])
        ->name('competitions.index');
    Route::get('/competitions/check-duplicate', [CompetitionController::class, 'checkDuplicate'])
        ->middleware('throttle:suggest')
        ->name('competitions.check-duplicate');

    Route::middleware('verified')->group(function (): void {
        Route::get('/competitions/create', [CompetitionController::class, 'create'])
            ->name('competitions.create');
        Route::post('/competitions', [CompetitionController::class, 'store'])
            ->name('competitions.store');
        Route::get('/competitions/{competition}/edit', [CompetitionController::class, 'edit'])
            ->whereNumber('competition')
            ->name('competitions.edit');
        Route::put('/competitions/{competition}', [CompetitionController::class, 'update'])
            ->whereNumber('competition')
            ->name('competitions.update');
        Route::delete('/competitions/{competition}', [CompetitionController::class, 'destroy'])
            ->whereNumber('competition')
            ->name('competitions.destroy');
    });

    Route::get('/competitions/{competition}', [CompetitionController::class, 'show'])
        ->whereNumber('competition')
        ->name('competitions.show');
});
