<?php

namespace App\Services;

use App\Enums\AvailabilityStatus;
use App\Models\User;

class ProfileCompletionService
{
    /**
     * Hitung persentase kelengkapan profil mahasiswa (0-100%) berdasarkan bobot SRS §4.1.
     *
     * Bobot total = 100%:
     * - Data diri dasar (nim, prodi, semester 1..14): 20%
     * - Keahlian (min. 1 user_skills): 25%
     * - Minat (min. 1 user_interests): 20%
     * - Status ketersediaan (availability_status valid): 10%
     * - Jadwal detail (min. 1 availabilities): 10%
     * - Bio (+2.5%) & Foto Profil (+2.5%): 5%
     * - Pengalaman (experience tidak kosong): 5%
     * - Portofolio (portfolio_url http/https valid): 5%
     *
     * @return array{
     *     percentage: int,
     *     min_required: int,
     *     is_completed: bool,
     *     items: list<array{
     *         key: string,
     *         label: string,
     *         weight: float|int,
     *         earned: float|int,
     *         completed: bool,
     *         hint: string
     *     }>,
     *     missing_items: list<array{
     *         key: string,
     *         label: string,
     *         weight: float|int,
     *         earned: float|int,
     *         completed: bool,
     *         hint: string
     *     }>
     * }
     */
    public function calculate(User $user, bool $useLoadedRelations = false): array
    {
        $minRequired = (int) config('teammatch.profile_completion_min', 70);
        $profile = ($useLoadedRelations && $user->relationLoaded('studentProfile'))
            ? $user->studentProfile
            : $user->studentProfile()->first();

        $hasBasicInfo = $profile !== null
            && $this->hasNonEmptyText($profile->nim)
            && $this->hasNonEmptyText($profile->prodi)
            && $profile->semester !== null
            && $profile->semester >= 1
            && $profile->semester <= 14;

        $skillsCount = $useLoadedRelations && $user->relationLoaded('userSkills')
            ? $user->userSkills->count()
            : ($useLoadedRelations && $user->relationLoaded('skills') ? $user->skills->count() : $user->userSkills()->count());
        $hasSkills = $skillsCount >= 1;

        $interestsCount = $useLoadedRelations && $user->relationLoaded('userInterests')
            ? $user->userInterests->count()
            : ($useLoadedRelations && $user->relationLoaded('interests') ? $user->interests->count() : $user->userInterests()->count());
        $hasInterests = $interestsCount >= 1;

        $hasAvailabilityStatus = $profile !== null
            && $profile->availability_status instanceof AvailabilityStatus;

        $availabilitiesCount = $useLoadedRelations && $user->relationLoaded('availabilities')
            ? $user->availabilities->count()
            : $user->availabilities()->count();
        $hasAvailabilities = $availabilitiesCount >= 1;

        $hasBio = $profile !== null && $this->hasNonEmptyText($profile->bio);
        $hasPhoto = $profile !== null && $this->hasNonEmptyText($profile->photo);
        $bioPhotoEarned = ($hasBio ? 2.5 : 0.0) + ($hasPhoto ? 2.5 : 0.0);

        $hasExperience = $profile !== null && $this->hasNonEmptyText($profile->experience);

        $hasPortfolio = $profile !== null && $this->isValidHttpUrl($profile->portfolio_url);

        $items = [
            [
                'key' => 'basic_info',
                'label' => 'Data Diri Dasar (NIM, Prodi & Semester)',
                'weight' => 20,
                'earned' => $hasBasicInfo ? 20 : 0,
                'completed' => $hasBasicInfo,
                'hint' => 'Lengkapi program studi dan semester aktif (1–14).',
            ],
            [
                'key' => 'skills',
                'label' => 'Keahlian (Skills)',
                'weight' => 25,
                'earned' => $hasSkills ? 25 : 0,
                'completed' => $hasSkills,
                'hint' => 'Pilih minimal 1 keahlian beserta tingkat kemahiran.',
            ],
            [
                'key' => 'interests',
                'label' => 'Bidang Minat (Interests)',
                'weight' => 20,
                'earned' => $hasInterests ? 20 : 0,
                'completed' => $hasInterests,
                'hint' => 'Pilih minimal 1 bidang minat lomba.',
            ],
            [
                'key' => 'availability_status',
                'label' => 'Status Ketersediaan',
                'weight' => 10,
                'earned' => $hasAvailabilityStatus ? 10 : 0,
                'completed' => $hasAvailabilityStatus,
                'hint' => 'Tentukan status ketersediaan Anda saat ini.',
            ],
            [
                'key' => 'availabilities',
                'label' => 'Jadwal Ketersediaan',
                'weight' => 10,
                'earned' => $hasAvailabilities ? 10 : 0,
                'completed' => $hasAvailabilities,
                'hint' => 'Tambahkan minimal 1 slot hari dan jam diskusi.',
            ],
            [
                'key' => 'bio_photo',
                'label' => 'Bio Singkat & Foto Profil',
                'weight' => 5,
                'earned' => $bioPhotoEarned,
                'completed' => $hasBio && $hasPhoto,
                'hint' => match (true) {
                    ! $hasBio && ! $hasPhoto => 'Tambahkan bio singkat (+2,5%) dan unggah foto profil (+2,5%).',
                    ! $hasBio => 'Tambahkan bio singkat untuk melengkapi +2,5%.',
                    ! $hasPhoto => 'Unggah foto profil untuk melengkapi +2,5%.',
                    default => 'Bio dan foto profil sudah lengkap.',
                },
            ],
            [
                'key' => 'experience',
                'label' => 'Pengalaman Lomba / Proyek',
                'weight' => 5,
                'earned' => $hasExperience ? 5 : 0,
                'completed' => $hasExperience,
                'hint' => 'Ceritakan pengalaman proyek atau kompetisi sebelumnya.',
            ],
            [
                'key' => 'portfolio',
                'label' => 'Tautan Portofolio',
                'weight' => 5,
                'earned' => $hasPortfolio ? 5 : 0,
                'completed' => $hasPortfolio,
                'hint' => 'Sertakan URL portofolio valid (GitHub, Behance, atau web pribadi).',
            ],
        ];

        $rawTotal = array_reduce(
            $items,
            static fn (float $carry, array $item): float => $carry + (float) $item['earned'],
            0.0
        );

        $percentage = (int) min(100, max(0, round($rawTotal)));
        $missingItems = array_values(array_filter(
            $items,
            static fn (array $item): bool => ! $item['completed']
        ));

        return [
            'percentage' => $percentage,
            'min_required' => $minRequired,
            'is_completed' => $percentage >= $minRequired,
            'items' => $items,
            'missing_items' => $missingItems,
        ];
    }

    /**
     * Hitung ulang dan simpan langsung ke kolom student_profiles.profile_completion.
     */
    public function recalculateAndSave(User $user): int
    {
        $result = $this->calculate($user);
        $percentage = $result['percentage'];

        $profile = $user->studentProfile()->first();

        if ($profile !== null) {
            $profile->forceFill([
                'profile_completion' => $percentage,
            ])->save();

            $user->setRelation('studentProfile', $profile);
        }

        return $percentage;
    }

    private function hasNonEmptyText(?string $value): bool
    {
        return $value !== null && trim($value) !== '';
    }

    private function isValidHttpUrl(?string $value): bool
    {
        if (! $this->hasNonEmptyText($value)) {
            return false;
        }

        $trimmed = trim((string) $value);

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }
}
