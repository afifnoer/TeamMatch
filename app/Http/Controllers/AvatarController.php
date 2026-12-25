<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AvatarController extends Controller
{
    /**
     * Sajikan foto profil mahasiswa dari local private disk hanya untuk pengguna terautentikasi (DEC-04).
     */
    public function show(User $user): BinaryFileResponse
    {
        if (! $user->is_active && ! request()->user()?->isAdmin()) {
            abort(404);
        }

        $photoPath = $user->studentProfile?->photo;

        if (! is_string($photoPath) || $photoPath === '' || ! str_starts_with($photoPath, 'avatars/') || str_contains($photoPath, '..')) {
            abort(404);
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($photoPath)) {
            abort(404);
        }

        $fullPath = $disk->path($photoPath);
        $mimeType = (string) ($disk->mimeType($photoPath) ?: '');

        if (! in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            abort(404);
        }

        $response = response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);

        $response->setPrivate();
        $response->setMaxAge(3600);

        return $response;
    }
}
