<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Support\Collection;

interface RecommendationEngineInterface
{
    /**
     * Mode A: Rekomendasi tim yang cocok untuk seorang mahasiswa pada kompetisi tertentu.
     */
    public function recommendTeamsForStudent(User $student, int $competitionId, int $limit = 20): Collection;

    /**
     * Mode B: Rekomendasi kandidat mahasiswa yang cocok untuk sebuah tim (opsional per posisi/role).
     */
    public function recommendStudentsForTeam(int $teamId, ?int $teamRequirementId = null, int $limit = 20): Collection;
}
