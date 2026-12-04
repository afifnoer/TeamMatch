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
        $photoPath = $user->studentProfile?->photo;

        if (! $photoPath) {
            abort(404);
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($photoPath)) {
            abort(404);
        }

        $fullPath = $disk->path($photoPath);
        $mimeType = $disk->mimeType($photoPath) ?: 'application/octet-stream';

        $response = response()->file($fullPath, [
            'Content-Type' => $mimeType,
        ]);

        $response->setPrivate();
        $response->setMaxAge(3600);

        return $response;
    }
}
