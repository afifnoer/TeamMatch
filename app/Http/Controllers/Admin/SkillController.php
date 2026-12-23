<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSkillRequest;
use App\Http\Requests\Admin\UpdateSkillRequest;
use App\Models\Skill;
use Illuminate\Http\RedirectResponse;

class SkillController extends Controller
{
    public function store(StoreSkillRequest $request): RedirectResponse
    {
        $skill = Skill::query()->create($request->validated());

        return redirect()
            ->route('admin.master.index', ['tab' => 'skills'])
            ->with('success', "Keahlian \"{$skill->name}\" berhasil ditambahkan.");
    }

    public function update(UpdateSkillRequest $request, Skill $skill): RedirectResponse
    {
        $skill->update($request->validated());

        return redirect()
            ->route('admin.master.index', ['tab' => 'skills'])
            ->with('success', "Keahlian \"{$skill->name}\" berhasil diperbarui.");
    }

    /**
     * DEC-09: Tolak penghapusan Skill apabila masih digunakan oleh mahasiswa atau kebutuhan tim.
     */
    public function destroy(Skill $skill): RedirectResponse
    {
        if ($skill->userSkills()->exists() || $skill->teamRequirementSkills()->exists()) {
            return redirect()
                ->route('admin.master.index', ['tab' => 'skills'])
                ->with('error', "Keahlian \"{$skill->name}\" masih digunakan oleh mahasiswa atau kebutuhan posisi tim sehingga tidak dapat dihapus.");
        }

        $name = $skill->name;
        $skill->delete();

        return redirect()
            ->route('admin.master.index', ['tab' => 'skills'])
            ->with('success', "Keahlian \"{$name}\" berhasil dihapus.");
    }
}
