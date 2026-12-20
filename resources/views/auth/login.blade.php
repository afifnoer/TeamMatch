@extends('layouts.auth-split')

@section('title', 'Masuk — TeamMatch')

@section('showcase')
    <div class="mb-5 h-1 w-10 rounded-full bg-brand-light" aria-hidden="true"></div>
    <h2 class="text-3xl font-extrabold leading-snug tracking-tight text-white">
        Kolaborasi lebih mudah, prestasi kompetisi lebih tinggi.
    </h2>
    <p class="mt-4 text-sm leading-relaxed text-brand-mint/85">
        Temukan anggota tim lintas program studi sesuai keahlian, ajukan dosen pembimbing, dan koordinasikan persiapan lomba dalam satu platform terpadu.
    </p>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">Masuk ke TeamMatch</h1>
        <p class="mt-1.5 text-sm text-ink-secondary">
            Gunakan email dan kata sandi akun mahasiswa, dosen, atau admin Anda.
        </p>
    </div>

    @if ($hasIntendedUrl || $intendedNotice)
        <div
            role="status"
            class="mb-5 flex items-start gap-2.5 rounded-xl border border-blue-200 bg-blue-50/80 px-3.5 py-3 text-xs leading-relaxed text-blue-800"
        >
            <svg class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
            </svg>
            <span>{{ $intendedNotice ?: 'Silakan masuk terlebih dahulu untuk membuka halaman yang Anda tuju.' }}</span>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('login.store') }}"
        x-data="{ showPassword: false, submitting: false }"
        @submit="submitting = true"
        class="space-y-4"
    >
        @csrf

        <!-- Email -->
        <div>
            <label for="email" class="block text-xs font-semibold text-ink-primary">Alamat Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@teammatch.ac.id"
                class="mt-1.5 block w-full rounded-lg border {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
            >
            @error('email')
                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="block text-xs font-semibold text-ink-primary">Kata Sandi</label>
                <a
                    href="{{ route('password.request') }}"
                    class="text-xs font-semibold text-brand-primary transition-colors hover:text-brand-secondary focus-visible:underline focus-visible:outline-none"
                >
                    Lupa kata sandi?
                </a>
            </div>
            <div class="relative mt-1.5">
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                    class="block w-full rounded-lg border {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white py-2.5 pr-10 pl-3.5 text-sm text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
                >
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-ink-secondary transition-colors hover:text-ink-primary focus-visible:outline-none"
                >
                    <svg x-show="!showPassword" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <svg x-show="showPassword" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Remember Me -->
        <div class="flex items-center pt-0.5">
            <input
                id="remember"
                name="remember"
                type="checkbox"
                value="1"
                @checked(old('remember'))
                class="h-4 w-4 rounded border-border-subtle accent-brand-primary focus:ring-brand-primary"
            >
            <label for="remember" class="ml-2 cursor-pointer text-xs font-medium text-ink-secondary">
                Ingat saya di perangkat ini
            </label>
        </div>

        <x-button type="submit" variant="primary" size="md" class="mt-2 w-full" x-bind:disabled="submitting">
            <span x-show="!submitting">Masuk</span>
            <span x-show="submitting" x-cloak>Memproses...</span>
        </x-button>
    </form>

    <div class="mt-6 border-t border-border-subtle pt-5 text-center text-sm text-ink-secondary">
        Belum punya akun mahasiswa?
        <a
            href="{{ route('register') }}"
            class="font-semibold text-brand-primary transition-colors hover:text-brand-secondary focus-visible:underline focus-visible:outline-none"
        >
            Daftar di sini
        </a>
    </div>
@endsection
