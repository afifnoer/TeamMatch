<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Lecturer\DashboardController as LecturerDashboardController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\ExploreTeamController;
use App\Http\Controllers\Student\ProfileAttributeController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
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
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:auth')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:auth')
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:auth')
        ->name('verification.send');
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
    });

    /*
    |--------------------------------------------------------------------------
    | Detail Tim Publik Non-Anggota Tanpa PII (Fase 5 — TASK-030, ROUTES_CONTRACT §2.6)
    |--------------------------------------------------------------------------
    */
    Route::get('/teams/{team}/public', [ExploreTeamController::class, 'show'])
        ->whereNumber('team')
        ->name('teams.public.show');

    Route::get('/lecturer/dashboard', [LecturerDashboardController::class, 'index'])
        ->middleware('role:lecturer')
        ->name('lecturer.dashboard');

    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])
        ->middleware('role:admin')
        ->name('admin.dashboard');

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
