<?php

namespace App\Http\Controllers;

use App\Enums\CompetitionStatus;
use App\Enums\TeamStatus;
use App\Enums\UserRole;
use App\Models\Competition;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class LandingController extends Controller
{
    /**
     * Halaman utama publik TeamMatch yang terhubung ke PostgreSQL dengan cache ringan.
     * Seluruh data yang diambil hanya proyeksi kolom publik tanpa PII sesuai SR-03.
     */
    public function index(): View
    {
        $publicData = Cache::remember('landing:public_data', 60, function (): array {
            $competitions = $this->fetchOpenCompetitions();

            return [
                'competitions' => $competitions,
                'stats' => [
                    'open_competitions_count' => $competitions->count(),
                    'teams_count' => Team::query()->count(),
                    'students_count' => User::query()
                        ->where('role', UserRole::STUDENT->value)
                        ->where('is_active', true)
                        ->count(),
                    'lecturers_count' => User::query()
                        ->where('role', UserRole::LECTURER->value)
                        ->where('is_active', true)
                        ->count(),
                ],
            ];
        });

        /** @var Collection<int, array<string, mixed>> $competitions */
        $competitions = $publicData['competitions'];

        $competitionTypes = $competitions
            ->pluck('competition_type')
            ->filter()
            ->unique()
            ->values();

        $matchPreview = [
            'team_name' => 'Tim Garuda AI',
            'competition_name' => 'GEMASTIK 2026',
            'match_percentage' => 87,
            'members_summary' => '2/4 Anggota',
            'roles' => ['Frontend Developer', 'ML Engineer'],
            'breakdown' => [
                ['label' => 'Keahlian', 'score' => 92],
                ['label' => 'Minat', 'score' => 88],
                ['label' => 'Jadwal', 'score' => 85],
            ],
            'reasons' => [
                'Keahlian Laravel, React & Python cocok dengan posisi terbuka',
                'Minat Artificial Intelligence & Software Engineering selaras',
                'Jadwal diskusi malam dan akhir pekan cocok 85%',
            ],
        ];

        return view('landing.index', [
            'stats' => $publicData['stats'],
            'competitions' => $competitions,
            'competitionTypes' => $competitionTypes,
            'matchPreview' => $matchPreview,
        ]);
    }

    /**
     * Mengambil daftar kompetisi berstatus OPEN dari PostgreSQL tanpa field PII.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function fetchOpenCompetitions(): Collection
    {
        return Competition::query()
            ->select([
                'id',
                'name',
                'organizer',
                'competition_type',
                'registration_end',
                'is_verified',
                'status',
            ])
            ->where('status', CompetitionStatus::OPEN->value)
            ->withCount([
                'teams as open_teams_count' => static fn ($query) => $query->where('status', TeamStatus::OPEN->value),
            ])
            ->orderBy('registration_end')
            ->get()
            ->map(static fn (Competition $competition): array => [
                'id' => $competition->id,
                'name' => $competition->name,
                'organizer' => $competition->organizer,
                'competition_type' => $competition->competition_type,
                'registration_end' => $competition->registration_end,
                'is_verified' => (bool) $competition->is_verified,
                'status' => $competition->status,
                'open_teams_count' => (int) $competition->open_teams_count,
            ]);
    }
}
