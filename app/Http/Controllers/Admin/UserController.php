<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdvisingStatus;
use App\Enums\AvailabilityStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\LecturerProfile;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\ProfileCompletionService;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly ProfileCompletionService $profileCompletionService,
    ) {}

    /**
     * Daftar akun pengguna dengan tab filter Mahasiswa / Dosen / Admin (GET /admin/users).
     */
    public function index(Request $request): View
    {
        $rawRole = $request->query('role', 'all');
        $rawSearch = $request->query('q', '');
        $rawStatus = $request->query('is_active', '');

        $role = is_string($rawRole) ? strtolower(trim($rawRole)) : 'all';
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $status = is_string($rawStatus) ? trim($rawStatus) : '';

        $validRoles = [UserRole::STUDENT->value, UserRole::LECTURER->value, UserRole::ADMIN->value];
        if (! in_array($role, $validRoles, true)) {
            $role = 'all';
        }

        $query = User::query()
            ->with([
                'studentProfile:id,user_id,nim,prodi,semester,profile_completion',
                'lecturerProfile:id,user_id,prodi,expertise,advising_status,bio',
            ])
            ->orderByDesc('created_at');

        if ($role !== 'all') {
            $query->where('role', $role);
        }

        if ($status === '1' || $status === '0') {
            $query->where('is_active', $status === '1');
        }

        if ($search !== '') {
            $pattern = '%'.addcslashes($search, '\\%_').'%';
            $query->where(static function ($nested) use ($pattern): void {
                $nested->where('name', 'ilike', $pattern)
                    ->orWhere('email', 'ilike', $pattern)
                    ->orWhereHas('studentProfile', static fn ($q) => $q->where('nim', 'ilike', $pattern)->orWhere('prodi', 'ilike', $pattern))
                    ->orWhereHas('lecturerProfile', static fn ($q) => $q->where('prodi', 'ilike', $pattern)->orWhere('expertise', 'ilike', $pattern));
            });
        }

        $users = $query->paginate(15)->withQueryString();

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as aggregate')
            ->groupBy('role')
            ->pluck('aggregate', 'role');

        $counts = [
            'all' => (int) $roleCounts->sum(),
            'student' => (int) ($roleCounts[UserRole::STUDENT->value] ?? 0),
            'lecturer' => (int) ($roleCounts[UserRole::LECTURER->value] ?? 0),
            'admin' => (int) ($roleCounts[UserRole::ADMIN->value] ?? 0),
        ];

        return view('admin.users.index', [
            'users' => $users,
            'counts' => $counts,
            'prodiOptions' => config('teammatch.prodi_options', []),
            'filters' => [
                'role' => $role,
                'q' => $search,
                'is_active' => $status,
            ],
        ]);
    }

    /**
     * Form tambah akun baru (terutama Dosen + lecturer_profiles & Admin — GET /admin/users/create).
     */
    public function create(): View
    {
        return view('admin.users.create', [
            'prodiOptions' => config('teammatch.prodi_options', []),
        ]);
    }

    /**
     * Simpan akun baru dalam transaksi (auto-verified email_verified_at = now() — DEC-05).
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $role = UserRole::from($validated['role']);

        /** @var User $newUser */
        $newUser = DB::transaction(function () use ($validated, $role): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $role,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            if ($role === UserRole::LECTURER) {
                LecturerProfile::query()->create([
                    'user_id' => $user->id,
                    'prodi' => $validated['prodi'],
                    'expertise' => $validated['expertise'],
                    'advising_status' => isset($validated['advising_status'])
                        ? AdvisingStatus::from($validated['advising_status'])
                        : AdvisingStatus::AVAILABLE,
                    'bio' => $validated['bio'] ?? null,
                ]);
            } elseif ($role === UserRole::STUDENT) {
                StudentProfile::query()->create([
                    'user_id' => $user->id,
                    'nim' => $validated['nim'],
                    'prodi' => $validated['prodi'],
                    'availability_status' => AvailabilityStatus::AVAILABLE,
                    'profile_completion' => 0,
                ]);

                $this->profileCompletionService->recalculateAndSave($user);
            }

            return $user;
        });

        $this->auditLogService->record(
            action: 'admin.user.created',
            model: $newUser,
            oldValues: null,
            newValues: [
                'name' => $newUser->name,
                'email' => $newUser->email,
                'role' => $newUser->role->value,
                'is_active' => true,
            ],
            actor: $request->user(),
        );

        Cache::forget('landing:public_data');

        return redirect()
            ->route('admin.users.index', ['role' => $role->value])
            ->with('success', "Akun {$newUser->name} ({$role->value}) berhasil dibuat dan langsung terverifikasi.");
    }

    /**
     * Edit data akun via modal/inline di /admin/users (PUT /admin/users/{user} — DEC-19 tanpa hard-delete).
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
        ];

        $passwordChanged = ! empty($validated['password']);

        DB::transaction(function () use ($user, $validated, $passwordChanged): void {
            $user->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            if ($passwordChanged) {
                $user->forceFill([
                    'password' => $validated['password'],
                    'password_changed_at' => now(),
                    'remember_token' => Str::random(60),
                ]);
            }

            $user->save();

            $hasLecturerFields = ! empty($validated['prodi'])
                || ! empty($validated['expertise'])
                || ! empty($validated['advising_status'])
                || array_key_exists('bio', $validated);

            if ($user->isLecturer() && $hasLecturerFields) {
                LecturerProfile::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'prodi' => ! empty($validated['prodi']) ? $validated['prodi'] : ($user->lecturerProfile?->prodi ?? 'Teknik Informatika'),
                        'expertise' => ! empty($validated['expertise']) ? $validated['expertise'] : ($user->lecturerProfile?->expertise ?? '-'),
                        'advising_status' => ! empty($validated['advising_status'])
                            ? AdvisingStatus::from($validated['advising_status'])
                            : ($user->lecturerProfile?->advising_status ?? AdvisingStatus::AVAILABLE),
                        'bio' => array_key_exists('bio', $validated) ? $validated['bio'] : $user->lecturerProfile?->bio,
                    ],
                );
            } elseif ($user->isStudent() && ! empty($validated['prodi']) && $user->studentProfile !== null) {
                $user->studentProfile->update([
                    'prodi' => $validated['prodi'],
                ]);
                $this->profileCompletionService->recalculateAndSave($user);
            }
        });

        if ($passwordChanged && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        if ($user->isStudent()) {
            RecommendationCacheInvalidator::invalidateForUser($user->id);
        }

        $this->auditLogService->record(
            action: 'admin.user.updated',
            model: $user,
            oldValues: $oldValues,
            newValues: [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password_reset_by_admin' => ! empty($validated['password']),
            ],
            actor: $request->user(),
        );

        return back()->with('success', "Data akun {$user->name} berhasil diperbarui.");
    }

    /**
     * Aktifkan / blokir akun spam + hentikan sesi segera (PATCH /admin/users/{user}/toggle-active).
     */
    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return back()->with('warning', 'Anda tidak dapat menonaktifkan akun Admin Anda sendiri.');
        }

        $oldActive = (bool) $user->is_active;
        $newActive = ! $oldActive;

        $user->forceFill(['is_active' => $newActive]);
        if (! $newActive) {
            $user->forceFill([
                'password_changed_at' => now(),
                'remember_token' => Str::random(60),
            ]);
        }

        $user->save();

        if (! $newActive && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        if ($user->isStudent()) {
            RecommendationCacheInvalidator::invalidateForUser($user->id);
        }

        $this->auditLogService->record(
            action: $newActive ? 'admin.user.activated' : 'admin.user.deactivated',
            model: $user,
            oldValues: ['is_active' => $oldActive],
            newValues: ['is_active' => $newActive],
            actor: $request->user(),
        );

        Cache::forget('landing:public_data');

        $message = $newActive
            ? "Akun {$user->name} telah diaktifkan kembali."
            : "Akun {$user->name} telah diblokir dan seluruh sesi aktifnya dihentikan.";

        return back()->with('success', $message);
    }
}
