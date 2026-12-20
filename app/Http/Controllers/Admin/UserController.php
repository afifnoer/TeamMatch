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
    ) {}

    /**
     * Daftar akun pengguna dengan tab filter Mahasiswa / Dosen / Admin (GET /admin/users).
     */
    public function index(Request $request): View
    {
        $role = strtolower(trim((string) $request->query('role', 'all')));
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('is_active', ''));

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
            $pattern = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
            $query->where(static function ($nested) use ($pattern): void {
                $nested->where('name', 'ilike', $pattern)
                    ->orWhere('email', 'ilike', $pattern)
                    ->orWhereHas('studentProfile', static fn ($q) => $q->where('nim', 'ilike', $pattern)->orWhere('prodi', 'ilike', $pattern))
                    ->orWhereHas('lecturerProfile', static fn ($q) => $q->where('prodi', 'ilike', $pattern)->orWhere('expertise', 'ilike', $pattern));
            });
        }

        $users = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => User::query()->count(),
            'student' => User::query()->where('role', UserRole::STUDENT->value)->count(),
            'lecturer' => User::query()->where('role', UserRole::LECTURER->value)->count(),
            'admin' => User::query()->where('role', UserRole::ADMIN->value)->count(),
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

        DB::transaction(function () use ($user, $validated): void {
            $updates = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (! empty($validated['password'])) {
                $updates['password'] = $validated['password'];
                $updates['password_changed_at'] = now();
                $updates['remember_token'] = Str::random(60);
            }

            $user->update($updates);

            if ($user->isLecturer() && (! empty($validated['prodi']) || ! empty($validated['expertise']))) {
                LecturerProfile::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'prodi' => $validated['prodi'] ?: ($user->lecturerProfile?->prodi ?? 'Teknik Informatika'),
                        'expertise' => $validated['expertise'] ?: ($user->lecturerProfile?->expertise ?? '-'),
                        'advising_status' => isset($validated['advising_status'])
                            ? AdvisingStatus::from($validated['advising_status'])
                            : ($user->lecturerProfile?->advising_status ?? AdvisingStatus::AVAILABLE),
                        'bio' => array_key_exists('bio', $validated) ? $validated['bio'] : $user->lecturerProfile?->bio,
                    ],
                );
            } elseif ($user->isStudent() && ! empty($validated['prodi']) && $user->studentProfile !== null) {
                $user->studentProfile->update([
                    'prodi' => $validated['prodi'],
                ]);
            }
        });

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

        $updates = ['is_active' => $newActive];
        if (! $newActive) {
            $updates['password_changed_at'] = now();
            $updates['remember_token'] = Str::random(60);
        }

        $user->update($updates);

        if (! $newActive && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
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
