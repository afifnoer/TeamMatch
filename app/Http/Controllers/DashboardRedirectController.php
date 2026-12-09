<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return match ($user->role) {
            UserRole::STUDENT => redirect()->route('student.dashboard'),
            UserRole::LECTURER => redirect()->route('lecturer.dashboard'),
            UserRole::ADMIN => redirect()->route('admin.dashboard'),
        };
    }
}
