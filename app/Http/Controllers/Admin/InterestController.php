<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInterestRequest;
use App\Http\Requests\Admin\UpdateInterestRequest;
use App\Models\Interest;
use Illuminate\Http\RedirectResponse;

class InterestController extends Controller
{
    public function store(StoreInterestRequest $request): RedirectResponse
    {
        $interest = Interest::query()->create($request->validated());

        return redirect()
            ->route('admin.master.index', ['tab' => 'interests'])
            ->with('success', "Minat \"{$interest->name}\" berhasil ditambahkan.");
    }

    public function update(UpdateInterestRequest $request, Interest $interest): RedirectResponse
    {
        $interest->update($request->validated());

        return redirect()
            ->route('admin.master.index', ['tab' => 'interests'])
            ->with('success', "Minat \"{$interest->name}\" berhasil diperbarui.");
    }

    /**
     * DEC-09: Tolak penghapusan Interest apabila masih digunakan oleh mahasiswa atau tim.
     */
    public function destroy(Interest $interest): RedirectResponse
    {
        if ($interest->userInterests()->exists() || $interest->teamInterests()->exists()) {
            return redirect()
                ->route('admin.master.index', ['tab' => 'interests'])
                ->with('error', "Minat \"{$interest->name}\" masih digunakan oleh mahasiswa atau tim sehingga tidak dapat dihapus.");
        }

        $name = $interest->name;
        $interest->delete();

        return redirect()
            ->route('admin.master.index', ['tab' => 'interests'])
            ->with('success', "Minat \"{$name}\" berhasil dihapus.");
    }
}
