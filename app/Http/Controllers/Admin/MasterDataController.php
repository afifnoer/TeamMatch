<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Interest;
use App\Models\Skill;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    /**
     * Halaman Data Master 2 Tab: Skills & Interests (GET /admin/master).
     */
    public function index(Request $request): View
    {
        $rawSearch = $request->query('q', '');
        $tab = $request->query('tab', 'skills') === 'interests' ? 'interests' : 'skills';
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $skills = Skill::query()
            ->withCount(['userSkills', 'teamRequirementSkills'])
            ->when($search !== '' && $tab === 'skills', static function ($query) use ($search): void {
                $pattern = '%'.addcslashes($search, '\\%_').'%';
                $query->where(static fn ($q) => $q->where('name', 'ilike', $pattern)->orWhere('category', 'ilike', $pattern));
            })
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $interests = Interest::query()
            ->withCount(['userInterests', 'teamInterests'])
            ->when($search !== '' && $tab === 'interests', static function ($query) use ($search): void {
                $pattern = '%'.addcslashes($search, '\\%_').'%';
                $query->where('name', 'ilike', $pattern);
            })
            ->orderBy('name')
            ->get();

        $skillCategories = Skill::query()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('admin.master.index', [
            'tab' => $tab,
            'search' => $search,
            'skills' => $skills,
            'interests' => $interests,
            'skillCategories' => $skillCategories,
        ]);
    }
}
