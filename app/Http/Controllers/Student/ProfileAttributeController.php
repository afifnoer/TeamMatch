<?php

namespace App\Http\Controllers\Student;

use App\Enums\SkillLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SyncAvailabilitiesRequest;
use App\Http\Requests\Student\SyncInterestsRequest;
use App\Http\Requests\Student\SyncSkillsRequest;
use App\Models\Availability;
use App\Models\Interest;
use App\Models\Skill;
use App\Models\User;
use App\Services\ProfileCompletionService;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ProfileAttributeController extends Controller
{
    public function __construct(
        private readonly ProfileCompletionService $completionService,
    ) {}

    public function syncSkills(SyncSkillsRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $skills = $request->validated('skills', []);
        $customSkills = $request->validated('custom_skills', []);

        DB::transaction(function () use ($user, $skills, $customSkills): void {
            $existingLevels = $user->skills()
                ->get(['skills.id'])
                ->mapWithKeys(static fn (Skill $skill): array => [
                    (int) $skill->id => $skill->pivot->level instanceof SkillLevel
                        ? $skill->pivot->level->value
                        : (string) ($skill->pivot->level ?? SkillLevel::INTERMEDIATE->value),
                ])
                ->all();

            $syncPayload = [];
            foreach ($skills as $item) {
                $skillId = (int) $item['skill_id'];
                $level = ! empty($item['level'])
                    ? (string) $item['level']
                    : ($existingLevels[$skillId] ?? SkillLevel::INTERMEDIATE->value);

                $syncPayload[$skillId] = [
                    'level' => $level,
                ];
            }

            foreach ($customSkills as $customName) {
                $skill = Skill::query()
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($customName)])
                    ->first();

                if ($skill === null) {
                    try {
                        $skill = Skill::query()->create([
                            'name' => $customName,
                            'category' => 'Lainnya',
                        ]);
                    } catch (UniqueConstraintViolationException) {
                        $skill = Skill::query()
                            ->whereRaw('LOWER(name) = ?', [mb_strtolower($customName)])
                            ->firstOrFail();
                    }
                }

                if (! array_key_exists((int) $skill->id, $syncPayload)) {
                    $syncPayload[(int) $skill->id] = [
                        'level' => $existingLevels[(int) $skill->id] ?? SkillLevel::INTERMEDIATE->value,
                    ];
                }
            }

            $user->skills()->sync($syncPayload);
        });

        $percentage = $this->completionService->recalculateAndSave($user);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        return redirect()
            ->route('student.profile.edit')
            ->with('active_tab', 'skills')
            ->with('success', "Daftar keahlian berhasil disimpan! Kelengkapan profil Anda sekarang {$percentage}%.");
    }

    public function syncInterests(SyncInterestsRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $interestIds = array_map('intval', $request->validated('interest_ids', []));
        $customInterests = $request->validated('custom_interests', []);

        DB::transaction(function () use ($user, $interestIds, $customInterests): void {
            $mergedIds = $interestIds;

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

            $user->interests()->sync(array_values(array_unique($mergedIds)));
        });

        $percentage = $this->completionService->recalculateAndSave($user);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        return redirect()
            ->route('student.profile.edit')
            ->with('active_tab', 'interests')
            ->with('success', "Bidang minat berhasil disimpan! Kelengkapan profil Anda sekarang {$percentage}%.");
    }

    public function syncAvailabilities(SyncAvailabilitiesRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $slots = $request->validated('availabilities', []);

        DB::transaction(function () use ($user, $slots): void {
            Availability::query()
                ->where('user_id', $user->id)
                ->delete();

            foreach ($slots as $slot) {
                Availability::query()->create([
                    'user_id' => $user->id,
                    'day' => $slot['day'],
                    'start_time' => $slot['start_time'].':00',
                    'end_time' => $slot['end_time'].':00',
                ]);
            }
        });

        $percentage = $this->completionService->recalculateAndSave($user);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        return redirect()
            ->route('student.profile.edit')
            ->with('active_tab', 'schedule')
            ->with('success', "Jadwal ketersediaan berhasil disimpan! Kelengkapan profil Anda sekarang {$percentage}%.");
    }
}
