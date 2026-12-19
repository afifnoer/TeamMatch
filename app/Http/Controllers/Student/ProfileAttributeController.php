<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SyncAvailabilitiesRequest;
use App\Http\Requests\Student\SyncInterestsRequest;
use App\Http\Requests\Student\SyncSkillsRequest;
use App\Models\Availability;
use App\Models\User;
use App\Services\ProfileCompletionService;
use App\Support\RecommendationCacheInvalidator;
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

        DB::transaction(function () use ($user, $skills): void {
            $syncPayload = [];
            foreach ($skills as $item) {
                $syncPayload[(int) $item['skill_id']] = [
                    'level' => $item['level'],
                ];
            }

            $user->skills()->sync($syncPayload);
        });

        $percentage = $this->completionService->recalculateAndSave($user);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        return redirect()
            ->route('student.profile.edit')
            ->with('success', "Daftar keahlian berhasil disimpan! Kelengkapan profil Anda sekarang {$percentage}%.");
    }

    public function syncInterests(SyncInterestsRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $interestIds = $request->validated('interest_ids', []);

        DB::transaction(function () use ($user, $interestIds): void {
            $user->interests()->sync(array_map('intval', $interestIds));
        });

        $percentage = $this->completionService->recalculateAndSave($user);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        return redirect()
            ->route('student.profile.edit')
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
            ->with('success', "Jadwal ketersediaan berhasil disimpan! Kelengkapan profil Anda sekarang {$percentage}%.");
    }
}
