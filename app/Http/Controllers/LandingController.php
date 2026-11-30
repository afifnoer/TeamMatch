<?php

namespace App\Http\Controllers;

use App\Enums\CompetitionStatus;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class LandingController extends Controller
{
    /**
     * Halaman utama publik TeamMatch (Fase 0: data dummy terstruktur 100% identik dengan skema PostgreSQL).
     * Seluruh data bebas dari PII sesuai SR-03.
     */
    public function index(): View
    {
        $competitions = $this->dummyOpenCompetitions();

        $stats = [
            'open_competitions_count' => $competitions->count(),
            'teams_count' => 54,
            'students_count' => 320,
            'lecturers_count' => 18,
        ];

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
            'stats' => $stats,
            'competitions' => $competitions,
            'competitionTypes' => $competitionTypes,
            'matchPreview' => $matchPreview,
        ]);
    }

    /**
     * Data lomba OPEN dummy terstruktur yang identik dengan proyeksi kolom PostgreSQL.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function dummyOpenCompetitions(): Collection
    {
        $nowUtc = CarbonImmutable::now('UTC');

        return collect([
            [
                'id' => 1,
                'name' => 'GEMASTIK 2026 — Pengembangan Perangkat Lunak',
                'organizer' => 'Puspresnas Kemendikbudristek',
                'competition_type' => 'Nasional',
                'registration_end' => $nowUtc->addDays(2)->setTime(16, 59),
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
                'open_teams_count' => 14,
            ],
            [
                'id' => 2,
                'name' => 'PKM-KC 2026 — Program Kreativitas Mahasiswa Karsa Cipta',
                'organizer' => 'Belmawa Kemendikbudristek',
                'competition_type' => 'Nasional',
                'registration_end' => $nowUtc->addDays(9)->setTime(16, 59),
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
                'open_teams_count' => 11,
            ],
            [
                'id' => 3,
                'name' => 'LIDM 2026 — Inovasi Teknologi Digital Pendidikan',
                'organizer' => 'Puspresnas Kemendikbudristek',
                'competition_type' => 'Nasional',
                'registration_end' => $nowUtc->addDays(14)->setTime(16, 59),
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
                'open_teams_count' => 7,
            ],
            [
                'id' => 4,
                'name' => 'National AI Challenge 2026',
                'organizer' => 'Asosiasi Riset Kecerdasan Buatan Indonesia',
                'competition_type' => 'Nasional',
                'registration_end' => $nowUtc->addDays(21)->setTime(16, 59),
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
                'open_teams_count' => 9,
            ],
            [
                'id' => 5,
                'name' => 'COMPFEST 2026 — Software Engineering Competition',
                'organizer' => 'Fasilkom Universitas Indonesia',
                'competition_type' => 'Nasional',
                'registration_end' => $nowUtc->addDays(17)->setTime(16, 59),
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
                'open_teams_count' => 8,
            ],
            [
                'id' => 6,
                'name' => 'Campus Innovation Hackathon 2026',
                'organizer' => 'BEM & Pusat Inkubasi Teknologi Kampus',
                'competition_type' => 'Internal Kampus',
                'registration_end' => $nowUtc->addDays(6)->setTime(16, 59),
                'is_verified' => false,
                'status' => CompetitionStatus::OPEN,
                'open_teams_count' => 5,
            ],
        ]);
    }
}
