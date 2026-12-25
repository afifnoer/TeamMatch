<?php

namespace App\Http\Controllers;

use App\Enums\CompetitionStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Http\Requests\Competition\StoreCompetitionRequest;
use App\Http\Requests\Competition\UpdateCompetitionRequest;
use App\Models\Competition;
use App\Models\Interest;
use App\Models\Skill;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\CompetitionDuplicateService;
use App\Support\DateTimeHelper;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class CompetitionController extends Controller
{
    public function __construct(
        private readonly CompetitionDuplicateService $duplicateService,
    ) {}

    public function index(Request $request): View
    {
        $rawTab = $request->query('tab', 'open');
        $rawSearch = $request->query('q', '');
        $rawType = $request->query('type', '');

        $tab = $rawTab === 'closed' ? 'closed' : 'open';
        $status = $tab === 'closed' ? CompetitionStatus::CLOSED : CompetitionStatus::OPEN;
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $selectedType = is_string($rawType) ? trim($rawType) : '';

        $query = Competition::query()
            ->select([
                'id',
                'name',
                'organizer',
                'competition_type',
                'registration_end',
                'location',
                'is_verified',
                'status',
            ])
            ->where('status', $status->value)
            ->withCount([
                'teams as open_teams_count' => static fn ($q) => $q->where('status', TeamStatus::OPEN->value),
            ]);

        if ($search !== '') {
            $escaped = addcslashes($search, '\\%_');
            $query->where(static function ($q) use ($escaped): void {
                $q->where('name', 'ILIKE', '%'.$escaped.'%')
                    ->orWhere('organizer', 'ILIKE', '%'.$escaped.'%')
                    ->orWhere('competition_type', 'ILIKE', '%'.$escaped.'%');
            });
        }

        if ($selectedType !== '') {
            $query->where('competition_type', $selectedType);
        }

        if ($status === CompetitionStatus::OPEN) {
            $query->orderBy('registration_end');
        } else {
            $query->orderByDesc('registration_end');
        }

        $competitions = $query->paginate(12)->withQueryString();

        $statusCounts = Competition::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $openCount = (int) ($statusCounts[CompetitionStatus::OPEN->value] ?? 0);
        $closedCount = (int) ($statusCounts[CompetitionStatus::CLOSED->value] ?? 0);

        $competitionTypes = Competition::query()
            ->select('competition_type')
            ->distinct()
            ->orderBy('competition_type')
            ->pluck('competition_type');

        return view('competitions.index', [
            'tab' => $tab,
            'search' => $search,
            'selectedType' => $selectedType,
            'competitions' => $competitions,
            'openCount' => $openCount,
            'closedCount' => $closedCount,
            'competitionTypes' => $competitionTypes,
        ]);
    }

    /**
     * Route JSON internal untuk saran live anti-duplikat (ROUTES_CONTRACT §4.1).
     */
    public function checkDuplicate(Request $request): JsonResponse
    {
        $rawParam = $request->query('q', '');
        $rawQuery = is_string($rawParam) ? trim($rawParam) : '';
        $matches = $this->duplicateService->suggestSimilar($rawQuery, 5);

        return response()->json([
            'query' => $rawQuery,
            'matches' => $matches->map(static fn (Competition $competition): array => [
                'id' => $competition->id,
                'name' => $competition->name,
                'organizer' => $competition->organizer,
                'status' => $competition->status->value,
                'is_verified' => (bool) $competition->is_verified,
                'open_teams_count' => (int) $competition->open_teams_count,
                'url' => route('competitions.show', $competition, false),
            ])->values()->all(),
        ]);
    }

    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('competitions.create', [
            'competitionTypes' => config('teammatch.competition_types', []),
            'dailyLimit' => (int) config('teammatch.student_daily_competition_limit', 3),
            'remainingQuota' => $this->duplicateService->remainingDailyQuota($user),
            'autoVerified' => $user->isAdmin() || $user->isLecturer(),
        ]);
    }

    public function store(StoreCompetitionRequest $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($this->duplicateService->hasReachedDailyLimit($user)) {
            $message = 'Batas unggah maksimal 3 kompetisi per hari telah tercapai.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 429);
            }

            return back()
                ->withInput()
                ->with('error', $message);
        }

        $validated = $request->validated();

        $existing = $this->duplicateService->findExactOpenDuplicate(
            $validated['name'],
            $validated['guide_url'] ?? null
        );

        if ($existing !== null) {
            return redirect()
                ->route('competitions.show', $existing)
                ->with('info', 'Kompetisi ini sudah terdaftar! Kamu langsung diarahkan ke halaman lombanya.');
        }

        try {
            $competition = Competition::query()->create([
                'created_by' => $user->id,
                'name' => $validated['name'],
                'normalized_name' => $this->duplicateService->normalizeName($validated['name']),
                'organizer' => $validated['organizer'],
                'competition_type' => $validated['competition_type'],
                'description' => $validated['description'],
                'registration_end' => DateTimeHelper::parseInputToUtc($validated['registration_end']),
                'location' => $validated['location'] ?? null,
                'guide_url' => $validated['guide_url'] ?? null,
                'normalized_guide_url' => $this->duplicateService->normalizeGuideUrl($validated['guide_url'] ?? null),
                'is_verified' => $user->isAdmin() || $user->isLecturer(),
                'status' => CompetitionStatus::OPEN,
            ]);
        } catch (UniqueConstraintViolationException) {
            $raceExisting = $this->duplicateService->findExactOpenDuplicate(
                $validated['name'],
                $validated['guide_url'] ?? null
            );

            if ($raceExisting !== null) {
                return redirect()
                    ->route('competitions.show', $raceExisting)
                    ->with('info', 'Kompetisi ini sudah terdaftar! Kamu langsung diarahkan ke halaman lombanya.');
            }

            return back()
                ->withInput()
                ->with('error', 'Kompetisi serupa baru saja ditambahkan oleh pengguna lain. Silakan periksa katalog lomba.');
        }

        Cache::forget('landing:public_data');

        return redirect()
            ->route('competitions.show', $competition)
            ->with('success', 'Kompetisi berhasil diunggah dan kini terbuka untuk pembentukan tim!');
    }

    public function show(Request $request, Competition $competition): View
    {
        $competition->load(['creator:id,name']);
        $competition->loadCount([
            'teams',
            'teams as open_teams_count' => static fn ($q) => $q->where('status', TeamStatus::OPEN->value),
        ]);

        $rawRoleFilter = $request->query('role_name', '');
        $rawSkillId = $request->query('skill_id');
        $rawInterestId = $request->query('interest_id');

        $statusFilter = $request->query('status', 'open') === 'all' ? 'all' : 'open';
        $roleFilter = is_string($rawRoleFilter) ? trim($rawRoleFilter) : '';
        $skillId = is_scalar($rawSkillId) && (string) $rawSkillId !== '' ? (int) $rawSkillId : null;
        $interestId = is_scalar($rawInterestId) && (string) $rawInterestId !== '' ? (int) $rawInterestId : null;
        $hasSlot = $request->boolean('has_slot');

        $teamsQuery = Team::query()
            ->select([
                'id',
                'competition_id',
                'name',
                'description',
                'min_members',
                'max_members',
                'status',
                'advisor_id',
                'created_at',
            ])
            ->where('competition_id', $competition->id)
            ->with([
                'requirements:id,team_id,role_name,quota',
                'requirements.skills:id,name',
                'interests:id,name',
            ])
            ->withCount('activeMembers');

        if ($statusFilter === 'open') {
            $teamsQuery->where('status', TeamStatus::OPEN->value);
        }

        if ($roleFilter !== '') {
            $escapedRole = addcslashes($roleFilter, '\\%_');
            $teamsQuery->whereHas(
                'requirements',
                static fn ($q) => $q->where('role_name', 'ILIKE', '%'.$escapedRole.'%')
            );
        }

        if ($skillId !== null) {
            $teamsQuery->whereHas(
                'requirements.skills',
                static fn ($q) => $q->where('skills.id', $skillId)
            );
        }

        if ($interestId !== null) {
            $teamsQuery->whereHas(
                'interests',
                static fn ($q) => $q->where('interests.id', $interestId)
            );
        }

        if ($hasSlot) {
            $teamsQuery->whereRaw(
                '(SELECT COUNT(*) FROM team_members WHERE team_members.team_id = teams.id AND team_members.status = ?) < teams.max_members',
                [TeamMemberStatus::ACTIVE->value]
            );
        }

        $teams = $teamsQuery
            ->orderByDesc('created_at')
            ->paginate(9)
            ->withQueryString();

        // Petakan relasi skills gabungan dari requirements agar x-team-card menampilkan chip keahlian rapi tanpa PII
        $teams->getCollection()->each(static function (Team $team): void {
            $skills = $team->requirements
                ->flatMap(static fn ($requirement) => $requirement->skills)
                ->unique('id')
                ->values();

            $team->setRelation('skills', $skills);
        });

        $skills = Skill::query()->orderBy('name')->get(['id', 'name']);
        $interests = Interest::query()->orderBy('name')->get(['id', 'name']);

        return view('competitions.show', [
            'competition' => $competition,
            'teams' => $teams,
            'skills' => $skills,
            'interests' => $interests,
            'filters' => [
                'status' => $statusFilter,
                'role_name' => $roleFilter,
                'skill_id' => $skillId,
                'interest_id' => $interestId,
                'has_slot' => $hasSlot,
            ],
        ]);
    }

    public function edit(Request $request, Competition $competition): View
    {
        Gate::authorize('update', $competition);

        $fromParam = $request->query('from');
        $referer = (string) $request->headers->get('referer', '');
        $isFromAdmin = ($request->user()?->isAdmin() ?? false)
            && (
                (is_string($fromParam) && $fromParam === 'admin')
                || str_contains($referer, '/admin/competitions')
            );

        return view('competitions.edit', [
            'competition' => $competition,
            'competitionTypes' => config('teammatch.competition_types', []),
            'isFromAdmin' => $isFromAdmin,
            'backUrl' => $isFromAdmin
                ? route('admin.competitions.index')
                : route('competitions.show', $competition),
            'backLabel' => $isFromAdmin
                ? 'Kembali ke Manajemen Kompetisi'
                : 'Kembali ke Detail Lomba',
        ]);
    }

    public function update(UpdateCompetitionRequest $request, Competition $competition): RedirectResponse
    {
        Gate::authorize('update', $competition);

        $validated = $request->validated();

        if ($competition->status === CompetitionStatus::OPEN) {
            $existing = $this->duplicateService->findExactOpenDuplicate(
                $validated['name'],
                $validated['guide_url'] ?? null,
                $competition->id
            );

            if ($existing !== null) {
                return back()
                    ->withInput()
                    ->with('error', 'Nama atau tautan panduan tersebut sudah digunakan oleh kompetisi aktif lain.');
            }
        }

        try {
            $competition->update([
                'name' => $validated['name'],
                'normalized_name' => $this->duplicateService->normalizeName($validated['name']),
                'organizer' => $validated['organizer'],
                'competition_type' => $validated['competition_type'],
                'description' => $validated['description'],
                'registration_end' => DateTimeHelper::parseInputToUtc($validated['registration_end']),
                'location' => $validated['location'] ?? null,
                'guide_url' => $validated['guide_url'] ?? null,
                'normalized_guide_url' => $this->duplicateService->normalizeGuideUrl($validated['guide_url'] ?? null),
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->with('error', 'Nama atau tautan panduan tersebut sudah digunakan oleh kompetisi aktif lain.');
        }

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForCompetition($competition->id);

        $rawFrom = $request->input('from');
        $redirectToAdmin = ($request->user()?->isAdmin() ?? false)
            && is_string($rawFrom)
            && $rawFrom === 'admin';

        return redirect()
            ->to($redirectToAdmin ? route('admin.competitions.index') : route('competitions.show', $competition))
            ->with('success', 'Perubahan data kompetisi berhasil disimpan.');
    }

    public function destroy(Competition $competition): RedirectResponse
    {
        Gate::authorize('delete', $competition);

        $competitionId = $competition->id;
        $affectedMemberIds = TeamMember::query()
            ->where('competition_id', $competitionId)
            ->where('status', TeamMemberStatus::ACTIVE->value)
            ->pluck('user_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $competition->delete();
        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForCompetition($competitionId);
        foreach ($affectedMemberIds as $memberId) {
            RecommendationCacheInvalidator::invalidateForUser($memberId);
        }

        return redirect()
            ->route('competitions.index')
            ->with('success', 'Kompetisi berhasil dihapus dari katalog.');
    }
}
