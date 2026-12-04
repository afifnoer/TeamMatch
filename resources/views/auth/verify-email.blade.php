@extends('layouts.auth')

@section('title', 'Verifikasi Email — TeamMatch')
@section('subtitle', 'Satu langkah lagi untuk mengaktifkan seluruh fitur akun Anda')

@section('content')
    <div class="text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-mint text-brand-dark">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
            </svg>
        </div>

        <h1 class="mt-4 text-xl font-bold tracking-tight text-ink-primary">Verifikasi Alamat Email Anda</h1>
        <p class="mt-2 text-sm leading-relaxed text-ink-secondary">
            Kami telah mengirimkan tautan verifikasi ke
            <span class="font-semibold text-ink-primary">{{ auth()->user()?->email }}</span>.
            Klik tautan tersebut untuk mulai mengunggah lomba, membentuk tim, dan melamar anggota.
        </p>
    </div>

    <div class="mt-6 space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button type="submit" variant="primary" size="md" class="w-full">
                Kirim Ulang Tautan Verifikasi
            </x-button>
        </form>

        <x-button :href="route('dashboard')" variant="secondary" size="md" class="w-full">
            Lanjutkan ke Dashboard
        </x-button>
    </div>

    <div class="mt-6 border-t border-border-subtle pt-4 text-center">
        <form method="POST" action="{{ route('logout') }}" class="inline">
            @csrf
            <button
                type="submit"
                class="cursor-pointer text-xs font-semibold text-ink-secondary transition hover:text-red-600 focus-visible:underline focus-visible:outline-none"
            >
                Keluar dari Akun
            </button>
        </form>
    </div>
@endsection
