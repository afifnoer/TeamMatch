<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\AdvisingStatus;
use App\Enums\TeamStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lecturer\UpdateLecturerProfileRequest;
use App\Models\LecturerProfile;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    /**
     * Halaman Profil Dosen Pembimbing (GET /lecturer/profile).
     */
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load('lecturerProfile');

        $activeAdvisedTeamsCount = $user->advisedTeams()
            ->where('status', '!=', TeamStatus::COMPLETED->value)
            ->count();

        return view('lecturer.profile', [
            'user' => $user,
            'profile' => $user->lecturerProfile,
            'prodiOptions' => config('teammatch.prodi_options', []),
            'activeAdvisedTeamsCount' => $activeAdvisedTeamsCount,
        ]);
    }

    /**
     * Simpan perubahan profil dosen & saklar cepat status ketersediaan (PUT /lecturer/profile).
     */
    public function update(UpdateLecturerProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        if ($request->boolean('quick_toggle') && $user->lecturerProfile !== null) {
            $newStatus = AdvisingStatus::from($validated['advising_status']);

            $user->lecturerProfile->update([
                'advising_status' => $newStatus,
            ]);

            $statusLabel = $newStatus === AdvisingStatus::AVAILABLE ? 'Bersedia Membimbing' : 'Penuh';

            return redirect()
                ->route('lecturer.dashboard')
                ->with('success', "Status ketersediaan pembimbingan diperbarui menjadi {$statusLabel}.");
        }

        LecturerProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'prodi' => $validated['prodi'],
                'expertise' => $validated['expertise'],
                'advising_status' => AdvisingStatus::from($validated['advising_status']),
                'bio' => $validated['bio'] ?? null,
            ],
        );

        return redirect()
            ->route('lecturer.profile.edit')
            ->with('success', 'Profil dosen pembimbing berhasil diperbarui.');
    }
}
