<?php

use App\Http\Controllers\LandingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Landing Page (Fase 0)
|--------------------------------------------------------------------------
*/
Route::get('/', [LandingController::class, 'index'])->name('landing');

/*
|--------------------------------------------------------------------------
| Fase 0 Placeholder Routes (Diganti implementasi penuh pada Fase 2 & Fase 4)
|--------------------------------------------------------------------------
*/
Route::get('/login', function (Request $request) {
    $previousInfo = $request->session()->get('info');
    $message = $previousInfo
        ? $previousInfo.' (Halaman masuk sedang disiapkan pada Fase 2.)'
        : 'Halaman masuk akan diaktifkan pada Fase 2. Jelajahi daftar lomba aktif yang tersedia.';

    return redirect()
        ->route('landing')
        ->with('info', $message);
})->name('login');

Route::get('/register', function () {
    return redirect()
        ->route('landing')
        ->with('info', 'Pendaftaran akun mahasiswa akan diaktifkan pada Fase 2.');
})->name('register');

Route::get('/competitions/{competition}', function (Request $request, string $competition) {
    $request->session()->put('url.intended', url()->current());

    return redirect()
        ->route('login')
        ->with('info', 'Silakan masuk terlebih dahulu untuk melihat detail lomba dan daftar tim yang tersedia.');
})->name('competitions.show');
