<?php

namespace App\Contracts;

use App\Models\Competition;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Collection;

interface RecommendationEngineInterface
{
    /**
     * Mode A: Rekomendasi tim yang cocok untuk seorang mahasiswa pada kompetisi tertentu.
     */
    public function recommendTeamsForStudent(User $student, Competition $competition, int $limit = 20): Collection;

    /**
     * Mode A (Lintas Lomba): Rekomendasi tim terbaik untuk seorang mahasiswa lintas seluruh kompetisi OPEN yang belum diikuti.
     */
    public function recommendTeamsAcrossOpenCompetitions(User $student, int $limit = 20): Collection;

    /**
     * Mode B: Rekomendasi kandidat mahasiswa yang cocok untuk sebuah tim (opsional per posisi/role).
     */
    public function recommendStudentsForTeam(Team $team, ?int $teamRequirementId = null, int $limit = 20): Collection;
}
