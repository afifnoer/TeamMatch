<?php

namespace App\Http\Controllers;

use App\Contracts\RecommendationEngineInterface;
use App\Enums\CompetitionStatus;
use App\Enums\DayOfWeek;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Http\Requests\Team\StoreTeamRequest;
use App\Http\Requests\Team\UpdateTeamRequest;
use App\Http\Requests\Team\UpdateTeamStatusRequest;
use App\Models\Competition;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Interest;
use App\Models\Skill;
use App\Models\Team;
use App\Models\TeamAvailability;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use App\Services\AdvisorService;
use App\Services\NotificationService;
use App\Services\RecruitmentService;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class TeamController extends Controller
{
    public function __construct(
        private readonly RecommendationEngineInterface $recommendationEngine,
        private readonly AdvisorService $advisorService,
        private readonly RecruitmentService $recruitmentService,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Halaman Tim Saya: Tab Tim Aktif & Tab Riwayat Selesai (COMPLETED — DEC-02).
     */
    public function myTeams(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $tab = $request->query('tab', 'active') === 'completed' ? 'completed' : 'active';

        $memberships = TeamMember::query()
            ->where('user_id', $user->id)
            ->where('status', TeamMemberStatus::ACTIVE->value)
            ->with([
                'team' => static function ($query): void {
                    $query->with([
                        'competition:id,name,organizer,status,registration_end',
                        'advisor:id,name',
                        'conversation:id,team_id',
                        'requirements:id,team_id,role_name,quota',
                        'requirements.skills:id,name',
                    ])->withCount('activeMembers');
                },
            ])
            ->orderByDesc('joined_at')
            ->get();

        $allTeams = $memberships
            ->pluck('team')
            ->filter()
            ->values();

        $activeTeams = $allTeams
            ->filter(static fn (Team $team): bool => $team->status !== TeamStatus::COMPLETED)
            ->values();

        $completedTeams = $allTeams
            ->filter(static fn (Team $team): bool => $team->status === TeamStatus::COMPLETED)
            ->values();

        return view('student.my-teams', [
            'tab' => $tab,
            'activeTeams' => $activeTeams,
            'completedTeams' => $completedTeams,
            'currentUserId' => $user->id,
        ]);
    }

    /**
     * Form Buat Tim (2 Langkah; support ?competition_id=).
     */
    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $openCompetitions = Competition::query()
            ->select(['id', 'name', 'organizer', 'competition_type', 'registration_end', 'is_verified'])
            ->where('status', CompetitionStatus::OPEN->value)
            ->orderBy('registration_end')
            ->get();

        $joinedCompetitionIds = TeamMember::query()
            ->where('user_id', $user->id)
            ->where('status', TeamMemberStatus::ACTIVE->value)
            ->pluck('competition_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $selectedCompetitionId = $request->filled('competition_id')
            ? (int) $request->query('competition_id')
            : null;

        return view('teams.create', [
            'competitions' => $openCompetitions,
            'joinedCompetitionIds' => $joinedCompetitionIds,
            'selectedCompetitionId' => $selectedCompetitionId,
            'interests' => Interest::query()->orderBy('name')->get(['id', 'name']),
            'skills' => Skill::query()->orderBy('category')->orderBy('name')->get(['id', 'name', 'category']),
            'daysOfWeek' => DayOfWeek::cases(),
        ]);
    }

    /**
     * Simpan tim baru secara transaksional:
     * - Cek kompetisi OPEN (BR-26) & belum aktif di tim lain pada lomba sama (BR-01)
     * - Buat teams, daftarkan ketua sebagai team_members ACTIVE 'Leader' (BR-02)
     * - Simpan team_interests, team_availabilities, team_requirements + skills
     * - Buat conversations tim & masukkan ketua ke conversation_members
     */
    public function store(StoreTeamRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        /** @var Competition $competition */
        $competition = Competition::query()->findOrFail($validated['competition_id']);

        if ($competition->status !== CompetitionStatus::OPEN) {
            return back()
                ->withInput()
                ->with('error', 'Pendaftaran kompetisi ini sudah ditutup; pembuatan tim dan rekrutmen tidak lagi tersedia.');
        }

        $alreadyActiveInCompetition = TeamMember::query()
            ->where('user_id', $user->id)
            ->where('competition_id', $competition->id)
            ->where('status', TeamMemberStatus::ACTIVE->value)
            ->exists();

        if ($alreadyActiveInCompetition) {
            return back()
                ->withInput()
                ->with('error', 'Kamu sudah tergabung aktif di tim lain pada kompetisi ini.');
        }

        try {
            /** @var array{team: Team, auto_cancelled: list<array{leader_id: int, team_id: int, team_name: string, student_name: string, kind: string}>} $team */
            $team = DB::transaction(function () use ($user, $competition, $validated): array {
                $team = Team::query()->create([
                    'competition_id' => $competition->id,
                    'leader_id' => $user->id,
                    'advisor_id' => null,
                    'name' => $validated['name'],
                    'description' => $validated['description'],
                    'min_members' => (int) $validated['min_members'],
                    'max_members' => (int) $validated['max_members'],
                    'status' => $validated['initial_status'],
                ]);

                // BR-02: Ketua otomatis menjadi anggota aktif pertama (team_requirement_id = NULL)
                TeamMember::query()->create([
                    'team_id' => $team->id,
                    'competition_id' => $competition->id,
                    'user_id' => $user->id,
                    'team_requirement_id' => null,
                    'role_name' => 'Leader',
                    'status' => TeamMemberStatus::ACTIVE,
                    'joined_at' => now(),
                ]);

                $resolvedInterestIds = $this->resolveInterestIds(
                    $validated['interest_ids'] ?? [],
                    $validated['custom_interests'] ?? []
                );
                if ($resolvedInterestIds !== []) {
                    $team->interests()->sync($resolvedInterestIds);
                }

                foreach ($validated['availabilities'] ?? [] as $slot) {
                    TeamAvailability::query()->create([
                        'team_id' => $team->id,
                        'day' => $slot['day'],
                        'start_time' => $slot['start_time'].':00',
                        'end_time' => $slot['end_time'].':00',
                    ]);
                }

                foreach ($validated['requirements'] ?? [] as $reqData) {
                    $requirement = TeamRequirement::query()->create([
                        'team_id' => $team->id,
                        'role_name' => $reqData['role_name'],
                        'description' => $reqData['description'] ?? null,
                        'quota' => (int) $reqData['quota'],
                    ]);

                    $skillIds = array_map('intval', $reqData['skill_ids'] ?? []);
                    if ($skillIds !== []) {
                        $requirement->skills()->sync($skillIds);
                    }
                }

                // Buat ruang percakapan tim & masukkan ketua sebagai peserta pertama
                $conversation = Conversation::query()->create([
                    'competition_id' => $competition->id,
                    'team_id' => $team->id,
                ]);

                ConversationMember::query()->create([
                    'conversation_id' => $conversation->id,
                    'user_id' => $user->id,
                    'joined_at' => now(),
                ]);

                // BR-16: Batalkan permintaan gabung / undangan PENDING lain milik pembuat tim di kompetisi sama
                $autoCancelledNotifications = $this->recruitmentService->autoCancelOtherPendingInSameCompetition(
                    user: $user,
                    acceptedTeam: $team,
                    excludeJoinRequestId: null,
                    excludeInvitationId: null,
                );

                return [
                    'team' => $team,
                    'auto_cancelled' => $autoCancelledNotifications,
                ];
            });
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->with('error', 'Kamu sudah tergabung aktif di tim lain pada kompetisi ini.');
        }

        /** @var Team $createdTeam */
        $createdTeam = $team['team'];
        $this->recruitmentService->dispatchAutoCancelNotifications($team['auto_cancelled']);

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForTeam($createdTeam);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        return redirect()
            ->route('teams.show', $createdTeam)
            ->with('success', 'Tim berhasil dibentuk! Ruang chat tim telah otomatis dibuat.');
    }

    /**
     * Detail Tim Internal (1 tab Anggota / 5 tab Ketua, support ?tab=).
     * DEC-19: Non-anggota yang mengakses /teams/{team} diarahkan ke teams.public.show (atau 403 sebelum TASK-030).
     */
    public function show(Request $request, Team $team): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! Gate::allows('view', $team)) {
            if (Route::has('teams.public.show')) {
                return redirect()->route('teams.public.show', $team);
            }

            abort(403, 'Anda tidak memiliki izin untuk mengakses atau mengubah data ini.');
        }

        $team->load([
            'competition:id,name,organizer,competition_type,status,registration_end,is_verified',
            'leader:id,name',
            'advisor:id,name',
            'advisor.lecturerProfile:id,user_id,prodi,expertise,advising_status',
            'activeMembers' => static fn ($q) => $q->with([
                'user:id,name',
                'user.studentProfile:id,user_id,prodi,semester,photo',
                'requirement:id,role_name',
            ])->orderBy('joined_at'),
            'requirements' => static fn ($q) => $q->with('skills:id,name')->withCount('activeMembers'),
            'interests:id,name',
            'availabilities',
            'conversation:id,team_id',
        ]);

        $isLeader = $team->leader_id === $user->id;
        $allowedTabs = $isLeader
            ? ['overview', 'settings', 'candidates', 'recruitment', 'advisor']
            : ['overview'];

        $rawRequestedTab = $request->query('tab', 'overview');
        $requestedTab = is_string($rawRequestedTab) ? $rawRequestedTab : 'overview';
        $activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'overview';

        $incomingJoinRequests = collect();
        $sentInvitations = collect();
        $candidateRecommendations = collect();
        $selectedCandidateRequirementId = null;
        $pendingInvitedUserIds = [];
        $advisorRequests = collect();
        $pendingAdvisorRequest = null;
        $lecturers = collect();
        $advisorSearch = '';
        $advisorProdi = '';

        if ($isLeader) {
            $incomingJoinRequests = $team->joinRequests()
                ->with([
                    'user:id,name',
                    'user.studentProfile:id,user_id,prodi,semester,photo',
                    'user.skills:id,name',
                    'requirement:id,role_name,quota',
                ])
                ->orderByRaw("CASE WHEN status = 'PENDING' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->get();

            $sentInvitations = $team->invitations()
                ->with([
                    'receiver:id,name',
                    'receiver.studentProfile:id,user_id,prodi,semester,photo',
                    'requirement:id,role_name,quota',
                ])
                ->orderByRaw("CASE WHEN status = 'PENDING' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->get();

            $pendingInvitedUserIds = $sentInvitations
                ->filter(static fn ($inv): bool => $inv->status === RequestStatus::PENDING && ($inv->expires_at === null || $inv->expires_at->isFuture()))
                ->pluck('receiver_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $advisorRequests = $team->advisorRequests()
                ->with([
                    'lecturer:id,name',
                    'lecturer.lecturerProfile:id,user_id,prodi,expertise,advising_status',
                ])
                ->orderByRaw("CASE WHEN status = 'PENDING' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->get();

            $pendingAdvisorRequest = $advisorRequests
                ->first(static fn ($req): bool => $req->status === RequestStatus::PENDING && ($req->expires_at === null || $req->expires_at->isFuture()));

            if ($activeTab === 'candidates') {
                $rawReqId = $request->query('team_requirement_id');
                $requestedReqId = is_scalar($rawReqId) && (string) $rawReqId !== ''
                    ? (int) $rawReqId
                    : null;

                if ($requestedReqId !== null && $team->requirements->contains('id', $requestedReqId)) {
                    $selectedCandidateRequirementId = $requestedReqId;
                }

                $candidateRecommendations = $this->recommendationEngine->recommendStudentsForTeam(
                    team: $team,
                    teamRequirementId: $selectedCandidateRequirementId,
                    limit: (int) config('teammatch.recommendation.default_limit', 20),
                );
            }

            if ($activeTab === 'advisor') {
                $rawAdvisorSearch = $request->query('q', $request->query('advisor_q', ''));
                $rawAdvisorProdi = $request->query('prodi', $request->query('advisor_prodi', ''));
                $advisorSearch = is_string($rawAdvisorSearch) ? trim($rawAdvisorSearch) : '';
                $advisorProdi = is_string($rawAdvisorProdi) ? trim($rawAdvisorProdi) : '';

                $lecturers = $this->advisorService->listAvailableLecturers(
                    search: $advisorSearch !== '' ? $advisorSearch : null,
                    prodi: $advisorProdi !== '' ? $advisorProdi : null,
                );
            }
        }

        return view('teams.show', [
            'team' => $team,
            'isLeader' => $isLeader,
            'activeTab' => $activeTab,
            'incomingJoinRequests' => $incomingJoinRequests,
            'sentInvitations' => $sentInvitations,
            'candidateRecommendations' => $candidateRecommendations,
            'selectedCandidateRequirementId' => $selectedCandidateRequirementId,
            'pendingInvitedUserIds' => $pendingInvitedUserIds,
            'advisorRequests' => $advisorRequests,
            'pendingAdvisorRequest' => $pendingAdvisorRequest,
            'lecturers' => $lecturers,
            'advisorSearch' => $advisorSearch,
            'advisorProdi' => $advisorProdi,
            'prodiOptions' => config('teammatch.prodi_options', []),
            'allInterests' => Interest::query()->orderBy('name')->get(['id', 'name']),
            'allSkills' => Skill::query()->orderBy('category')->orderBy('name')->get(['id', 'name', 'category']),
            'daysOfWeek' => DayOfWeek::cases(),
        ]);
    }

    /**
     * Update info tim, min/max_members (DEC-15), minat, dan jadwal anti-overlap (DEC-17).
     */
    public function update(UpdateTeamRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('update', $team);

        $team->load('competition');

        if ($team->status === TeamStatus::COMPLETED) {
            return back()->with('error', 'Tim yang sudah ditandai selesai tidak dapat diubah lagi.');
        }

        if ($team->competition->status !== CompetitionStatus::OPEN) {
            return back()->with('error', 'Pendaftaran kompetisi ini sudah ditutup; pengaturan tim tidak lagi dapat diubah.');
        }

        $validated = $request->validated();

        $errorMessage = DB::transaction(function () use ($request, $team, $validated): ?string {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()
                ->with('competition')
                ->whereKey($team->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTeam->status === TeamStatus::COMPLETED) {
                return 'Tim yang sudah ditandai selesai tidak dapat diubah lagi.';
            }

            if ($lockedTeam->competition->status !== CompetitionStatus::OPEN) {
                return 'Pendaftaran kompetisi ini sudah ditutup; pengaturan tim tidak lagi dapat diubah.';
            }

            $activeCount = $lockedTeam->activeMembers()->count();
            $totalRequirementQuota = (int) $lockedTeam->requirements()->sum('quota');

            $newMinMembers = (int) $validated['min_members'];
            $newMaxMembers = (int) $validated['max_members'];

            if ($newMaxMembers < $activeCount) {
                return "Jumlah anggota maksimal tidak boleh kurang dari anggota aktif saat ini ({$activeCount}).";
            }

            if (($newMaxMembers - 1) < $totalRequirementQuota) {
                return 'Jumlah anggota maksimal tidak mencukupi total kuota posisi yang sudah ditentukan.';
            }

            $hasAdvisorOrPendingRequest = $lockedTeam->advisor_id !== null
                || $lockedTeam->advisorRequests()
                    ->where('status', RequestStatus::PENDING->value)
                    ->where(static fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->exists();

            if ($hasAdvisorOrPendingRequest && $newMinMembers > $activeCount) {
                return "Jumlah anggota minimal tidak boleh melebihi anggota aktif saat ini ({$activeCount}) karena tim sudah memiliki Dosen Pembimbing atau pengajuan dosen yang sedang menunggu.";
            }

            // DEC-15 & BR-10: Jika max_members == active_members_count -> otomatis FULL.
            // Jika dinaikkan dari FULL -> tetap FULL sampai ketua membukanya manual.
            $nextStatus = $lockedTeam->status;
            if ($newMaxMembers === $activeCount && $lockedTeam->status !== TeamStatus::COMPLETED) {
                $nextStatus = TeamStatus::FULL;
            }

            $lockedTeam->update([
                'name' => $validated['name'],
                'description' => $validated['description'],
                'min_members' => $newMinMembers,
                'max_members' => $newMaxMembers,
                'status' => $nextStatus,
            ]);

            if ($request->has('interest_ids') || $request->has('custom_interests') || $request->boolean('sync_interests')) {
                $resolvedInterestIds = $this->resolveInterestIds(
                    $validated['interest_ids'] ?? [],
                    $validated['custom_interests'] ?? []
                );
                $lockedTeam->interests()->sync($resolvedInterestIds);
            }

            if ($request->has('availabilities') || $request->boolean('sync_availabilities')) {
                TeamAvailability::query()->where('team_id', $lockedTeam->id)->delete();

                foreach ($validated['availabilities'] ?? [] as $slot) {
                    TeamAvailability::query()->create([
                        'team_id' => $lockedTeam->id,
                        'day' => $slot['day'],
                        'start_time' => $slot['start_time'].':00',
                        'end_time' => $slot['end_time'].':00',
                    ]);
                }
            }

            return null;
        });

        if ($errorMessage !== null) {
            return back()->withInput()->with('error', $errorMessage);
        }

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForTeam($team);

        return redirect()
            ->route('teams.show', ['team' => $team, 'tab' => 'settings'])
            ->with('success', 'Pengaturan tim berhasil diperbarui.');
    }

    /**
     * Ubah status tim: OPEN <-> CLOSED (BR-10) atau COMPLETED (hanya saat lomba CLOSED — DEC-02).
     */
    public function updateStatus(UpdateTeamStatusRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('updateStatus', $team);

        $team->load('competition');
        $targetStatus = TeamStatus::from($request->validated('status'));

        if ($team->status === TeamStatus::COMPLETED) {
            return back()->with('warning', 'Tim yang sudah ditandai selesai tidak dapat diubah statusnya lagi.');
        }

        if ($targetStatus === TeamStatus::COMPLETED) {
            // DEC-02: Hanya izinkan COMPLETED saat kompetisi berstatus CLOSED
            if ($team->competition->status !== CompetitionStatus::CLOSED) {
                return back()->with('warning', 'Tim hanya dapat ditandai selesai setelah pendaftaran kompetisi ditutup (CLOSED).');
            }

            $blocked = DB::transaction(function () use ($team): ?string {
                /** @var Team $lockedTeam */
                $lockedTeam = Team::query()->with('competition')->whereKey($team->id)->lockForUpdate()->firstOrFail();

                if ($lockedTeam->status === TeamStatus::COMPLETED) {
                    return 'Tim yang sudah ditandai selesai tidak dapat diubah statusnya lagi.';
                }

                if ($lockedTeam->competition->status !== CompetitionStatus::CLOSED) {
                    return 'Tim hanya dapat ditandai selesai setelah pendaftaran kompetisi ditutup (CLOSED).';
                }

                $lockedTeam->update(['status' => TeamStatus::COMPLETED]);

                // DEC-02: Pertahankan team_members.status = ACTIVE sebagai arsip riwayat,
                // dan batalkan seluruh pending requests pada tim tersebut.
                $this->cancelAllPendingRequests($lockedTeam, 'Tim telah ditandai selesai');

                return null;
            });

            if ($blocked !== null) {
                return back()->with('warning', $blocked);
            }

            Cache::forget('landing:public_data');
            RecommendationCacheInvalidator::invalidateForTeam($team);

            return redirect()
                ->route('teams.show', $team)
                ->with('success', 'Tim telah ditandai selesai (COMPLETED). Riwayat anggota tetap tersimpan dan chat berubah ke mode hanya baca.');
        }

        if ($targetStatus === TeamStatus::OPEN) {
            // BR-26: Tidak boleh membuka rekrutmen jika kompetisi sudah CLOSED
            if ($team->competition->status !== CompetitionStatus::OPEN) {
                return back()->with('error', 'Pendaftaran kompetisi ini sudah ditutup; pembuatan tim dan rekrutmen tidak lagi tersedia.');
            }

            $openError = DB::transaction(function () use ($team): ?string {
                /** @var Team $lockedTeam */
                $lockedTeam = Team::query()->with('competition')->whereKey($team->id)->lockForUpdate()->firstOrFail();

                if ($lockedTeam->status === TeamStatus::COMPLETED) {
                    return 'Tim yang sudah ditandai selesai tidak dapat diubah statusnya lagi.';
                }

                if ($lockedTeam->competition->status !== CompetitionStatus::OPEN) {
                    return 'Pendaftaran kompetisi ini sudah ditutup; pembuatan tim dan rekrutmen tidak lagi tersedia.';
                }

                $activeCount = $lockedTeam->activeMembers()->count();

                // BR-10: Hanya boleh OPEN jika active_members < max_members
                if ($activeCount >= $lockedTeam->max_members) {
                    return 'Kuota tim sudah penuh sehingga status tidak dapat dibuka kembali.';
                }

                $lockedTeam->update(['status' => TeamStatus::OPEN]);

                return null;
            });

            if ($openError !== null) {
                return back()->with('error', $openError);
            }

            Cache::forget('landing:public_data');
            RecommendationCacheInvalidator::invalidateForTeam($team);

            return redirect()
                ->route('teams.show', ['team' => $team, 'tab' => 'settings'])
                ->with('success', 'Status tim berhasil dibuka kembali (OPEN) untuk menerima anggota.');
        }

        // Target: CLOSED
        $closeError = DB::transaction(function () use ($team): ?string {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->status === TeamStatus::COMPLETED) {
                return 'Tim yang sudah ditandai selesai tidak dapat diubah statusnya lagi.';
            }

            $lockedTeam->update(['status' => TeamStatus::CLOSED]);

            return null;
        });

        if ($closeError !== null) {
            return back()->with('warning', $closeError);
        }

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForTeam($team);

        return redirect()
            ->route('teams.show', ['team' => $team, 'tab' => 'settings'])
            ->with('success', 'Status tim berhasil diubah menjadi tertutup (CLOSED).');
    }

    /**
     * Bubarkan / hapus tim hanya jika anggota aktif == 1 (ketua sendirian — BR-15).
     */
    public function destroy(Team $team): RedirectResponse
    {
        Gate::authorize('delete', $team);

        if ($team->status === TeamStatus::COMPLETED) {
            return back()->with('error', 'Tim yang sudah ditandai selesai tidak dapat dibubarkan.');
        }

        $teamName = $team->name;
        $teamId = $team->id;
        $competitionId = $team->competition_id;
        $leaderId = (int) $team->leader_id;

        /** @var array{error: ?string, level: string, affected_user_ids: list<int>} $destroyResult */
        $destroyResult = DB::transaction(function () use ($team): array {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->status === TeamStatus::COMPLETED) {
                return [
                    'error' => 'Tim yang sudah ditandai selesai tidak dapat dibubarkan.',
                    'level' => 'error',
                    'affected_user_ids' => [],
                ];
            }

            if ($lockedTeam->activeMembers()->count() > 1) {
                return [
                    'error' => 'Alihkan jabatan Ketua Tim ke anggota lain terlebih dahulu sebelum keluar atau keluarkan anggota lain sebelum membubarkan tim.',
                    'level' => 'warning',
                    'affected_user_ids' => [],
                ];
            }

            $pendingApplicantIds = $lockedTeam->joinRequests()
                ->where('status', RequestStatus::PENDING->value)
                ->pluck('user_id')
                ->all();
            $pendingInviteeIds = $lockedTeam->invitations()
                ->where('status', RequestStatus::PENDING->value)
                ->pluck('receiver_id')
                ->all();
            $pendingLecturerIds = $lockedTeam->advisorRequests()
                ->where('status', RequestStatus::PENDING->value)
                ->pluck('lecturer_id')
                ->all();

            $affectedUserIds = array_values(array_unique(array_filter(array_map('intval', [
                $lockedTeam->advisor_id,
                ...$pendingApplicantIds,
                ...$pendingInviteeIds,
                ...$pendingLecturerIds,
            ]))));

            $this->cancelAllPendingRequests($lockedTeam, 'Tim telah dibubarkan oleh ketua');
            $lockedTeam->delete();

            return [
                'error' => null,
                'level' => 'success',
                'affected_user_ids' => $affectedUserIds,
            ];
        });

        if ($destroyResult['error'] !== null) {
            return back()->with($destroyResult['level'], $destroyResult['error']);
        }

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForCompetition($competitionId);
        RecommendationCacheInvalidator::invalidateForUser($leaderId);

        if ($destroyResult['affected_user_ids'] !== []) {
            $this->notificationService->sendMany(
                users: $destroyResult['affected_user_ids'],
                type: 'team_disbanded',
                title: "Tim {$teamName} Telah Dibubarkan",
                message: "Ketua Tim telah membubarkan {$teamName}. Seluruh pengajuan atau pembimbingan terkait tim ini telah dihentikan.",
                data: [
                    'url' => route('dashboard', [], false),
                    'entity_type' => 'team',
                    'entity_id' => $teamId,
                ],
            );
        }

        return redirect()
            ->route('teams.my')
            ->with('success', 'Tim berhasil dibubarkan.');
    }

    /**
     * Batalkan seluruh join_requests, invitations, dan advisor_requests yang masih PENDING pada tim.
     */
    private function cancelAllPendingRequests(Team $team, string $joinRequestCancelReason): void
    {
        $team->joinRequests()
            ->where('status', RequestStatus::PENDING->value)
            ->update([
                'status' => RequestStatus::CANCELLED->value,
                'cancel_reason' => $joinRequestCancelReason,
            ]);

        $team->invitations()
            ->where('status', RequestStatus::PENDING->value)
            ->update([
                'status' => RequestStatus::CANCELLED->value,
            ]);

        $team->advisorRequests()
            ->where('status', RequestStatus::PENDING->value)
            ->update([
                'status' => RequestStatus::CANCELLED->value,
            ]);
    }

    /**
     * Gabungkan interest_ids master dengan custom_interests (upsert case-insensitive ke tabel interests).
     *
     * @param  array<int|string>  $interestIds
     * @param  array<string>  $customInterests
     * @return list<int>
     */
    private function resolveInterestIds(array $interestIds, array $customInterests): array
    {
        $mergedIds = array_map('intval', $interestIds);

        foreach ($customInterests as $customName) {
            $interest = Interest::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($customName)])
                ->first();

            if ($interest === null) {
                try {
                    $interest = Interest::query()->create([
                        'name' => $customName,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    $interest = Interest::query()
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($customName)])
                        ->firstOrFail();
                }
            }

            $mergedIds[] = (int) $interest->id;
        }

        return array_values(array_unique($mergedIds));
    }
}
