<?php

namespace App\Http\Controllers\Student;

use App\Enums\AvailabilityStatus;
use App\Enums\DayOfWeek;
use App\Enums\SkillLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\UpdateProfileRequest;
use App\Http\Requests\Student\UploadProfilePhotoRequest;
use App\Models\Interest;
use App\Models\Skill;
use App\Models\User;
use App\Services\ProfileCompletionService;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileCompletionService $completionService,
    ) {}

    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load([
            'studentProfile',
            'skills',
            'interests',
            'availabilities',
        ]);

        $completion = $this->completionService->calculate($user, useLoadedRelations: true);

        $skillsByCategory = Skill::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Skill $skill): string => $skill->category ?: 'Lainnya');

        $interests = Interest::query()
            ->orderBy('name')
            ->get();

        $userSkillLevels = $user->skills
            ->mapWithKeys(fn (Skill $skill): array => [
                $skill->id => $skill->pivot->level instanceof SkillLevel
                    ? $skill->pivot->level->value
                    : (string) $skill->pivot->level,
            ])
            ->all();

        $selectedInterestIds = $user->interests
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $dayOrder = array_flip(DayOfWeek::values());
        $availabilities = $user->availabilities
            ->sortBy([
                fn ($slot): int => $dayOrder[$slot->day instanceof DayOfWeek ? $slot->day->value : (string) $slot->day] ?? 99,
                fn ($slot): string => (string) $slot->start_time,
            ])
            ->map(fn ($slot): array => [
                'day' => $slot->day instanceof DayOfWeek ? $slot->day->value : (string) $slot->day,
                'start_time' => substr((string) $slot->start_time, 0, 5),
                'end_time' => substr((string) $slot->end_time, 0, 5),
            ])
            ->values()
            ->all();

        return view('student.profile', [
            'user' => $user,
            'profile' => $user->studentProfile,
            'completion' => $completion,
            'prodiOptions' => config('teammatch.prodi_options', []),
            'availabilityStatuses' => AvailabilityStatus::cases(),
            'skillLevels' => SkillLevel::cases(),
            'daysOfWeek' => DayOfWeek::cases(),
            'skillsByCategory' => $skillsByCategory,
            'interests' => $interests,
            'userSkillLevels' => $userSkillLevels,
            'selectedInterestIds' => $selectedInterestIds,
            'availabilities' => $availabilities,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            if (array_key_exists('name', $validated)) {
                $user->update(['name' => $validated['name']]);
            }

            $user->studentProfile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'prodi' => $validated['prodi'],
                    'semester' => $validated['semester'] ?? null,
                    'bio' => $validated['bio'] ?? null,
                    'availability_status' => $validated['availability_status'],
                    'availability_description' => $validated['availability_description'] ?? null,
                    'experience' => $validated['experience'] ?? null,
                    'portfolio_url' => $validated['portfolio_url'] ?? null,
                ]
            );
        });

        $percentage = $this->completionService->recalculateAndSave($user);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        return redirect()
            ->route('student.profile.edit')
            ->with('active_tab', 'profile')
            ->with('success', "Profil berhasil diperbarui! Kelengkapan profil Anda sekarang {$percentage}%.");
    }

    public function uploadPhoto(UploadProfilePhotoRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->studentProfile()->firstOrFail();

        /** @var UploadedFile $file */
        $file = $request->file('photo');

        $mimeType = (string) $file->getMimeType();
        $extension = $this->extensionFromMime($mimeType);
        $filename = Str::uuid()->toString().'.'.$extension;
        $storagePath = 'avatars/'.$filename;

        $disk = Storage::disk('local');
        $storedReencoded = $this->storeSanitizedAvatar($disk, $file, $storagePath, $mimeType);

        if (! $storedReencoded) {
            $disk->putFileAs('avatars', $file, $filename);
        }

        $oldPhoto = $profile->photo;

        try {
            $profile->update(['photo' => $storagePath]);
        } catch (\Throwable $e) {
            if ($disk->exists($storagePath)) {
                $disk->delete($storagePath);
            }

            throw $e;
        }

        if ($oldPhoto !== null && $oldPhoto !== '' && $oldPhoto !== $storagePath && $disk->exists($oldPhoto)) {
            $disk->delete($oldPhoto);
        }

        $percentage = $this->completionService->recalculateAndSave($user);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        return redirect()
            ->route('student.profile.edit')
            ->with('active_tab', 'profile')
            ->with('success', "Foto profil berhasil diperbarui! Kelengkapan profil Anda sekarang {$percentage}%.");
    }

    /**
     * Re-encode gambar melalui GD untuk menghapus metadata EXIF/GPS bila ekstensi tersedia.
     */
    private function storeSanitizedAvatar(\Illuminate\Contracts\Filesystem\Filesystem $disk, UploadedFile $file, string $storagePath, string $mimeType): bool
    {
        if (! extension_loaded('gd')) {
            return false;
        }

        $realPath = $file->getRealPath();
        if (! is_string($realPath) || ! is_readable($realPath)) {
            return false;
        }

        $image = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
            default => false,
        };

        if ($image === false) {
            return false;
        }

        ob_start();
        $encoded = match ($mimeType) {
            'image/jpeg' => @imagejpeg($image, null, 90),
            'image/png' => (static function ($img): bool {
                imagealphablending($img, false);
                imagesavealpha($img, true);

                return @imagepng($img, null, 6);
            })($image),
            'image/webp' => function_exists('imagewebp') ? @imagewebp($image, null, 88) : false,
            default => false,
        };
        $binary = ob_get_clean();
        imagedestroy($image);

        if (! $encoded || ! is_string($binary) || $binary === '') {
            return false;
        }

        return $disk->put($storagePath, $binary);
    }

    public function deletePhoto(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->studentProfile()->first();

        if ($profile !== null && $profile->photo) {
            $disk = Storage::disk('local');
            if ($disk->exists($profile->photo)) {
                $disk->delete($profile->photo);
            }

            $profile->update(['photo' => null]);
        }

        $percentage = $this->completionService->recalculateAndSave($user);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        return redirect()
            ->route('student.profile.edit')
            ->with('active_tab', 'profile')
            ->with('success', "Foto profil berhasil dihapus. Kelengkapan profil Anda sekarang {$percentage}%.");
    }

    private function extensionFromMime(string $mimeType): string
    {
        return match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }
}
