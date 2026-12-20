@extends('layouts.auth-split')

@section('title', 'Daftar Akun Mahasiswa — TeamMatch')

@section('showcase')
    <div class="mb-5 h-1 w-10 rounded-full bg-brand-light" aria-hidden="true"></div>
    <h2 class="text-3xl font-extrabold leading-snug tracking-tight text-white">
        Bangun tim kompetisi impianmu bersama rekan lintas prodi.
    </h2>
    <p class="mt-4 text-sm leading-relaxed text-brand-mint/85">
        Daftar akun mahasiswa untuk melengkapi profil keahlian, menjelajahi kompetisi aktif, dan bergabung dengan tim terbaik di kampus.
    </p>
@endsection

@section('content')
    <div class="mb-5">
        <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">Daftar Akun Mahasiswa</h1>
        <p class="mt-1 text-sm text-ink-secondary">
            Lengkapi data dasar berikut untuk mulai bergabung atau membentuk tim lomba.
        </p>
    </div>

    @if (session()->has('url.intended'))
        <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-blue-200 bg-blue-50/80 px-3.5 py-3 text-xs leading-relaxed text-blue-800">
            <svg class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
            </svg>
            <span>Setelah mendaftar dan memverifikasi email, Anda akan otomatis diarahkan ke halaman yang sebelumnya Anda buka.</span>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('register.store') }}"
        x-data="{
            showPassword: false,
            showConfirm: false,
            prodiOptions: @js($prodiOptions),
            selectedProdi: @js(in_array(old('prodi'), $prodiOptions, true) ? old('prodi') : (old('prodi') ? '__custom__' : '')),
            customProdi: @js(! in_array(old('prodi'), $prodiOptions, true) ? (string) old('prodi', '') : ''),
            submitting: false,
            get prodiValue() {
                return this.selectedProdi === '__custom__' ? this.customProdi : this.selectedProdi;
            }
        }"
        @submit="submitting = true"
        class="space-y-3.5"
    >
        @csrf

        <!-- Nama Lengkap -->
        <div>
            <label for="name" class="block text-xs font-semibold text-ink-primary">Nama Lengkap</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                required
                autofocus
                autocomplete="name"
                placeholder="Contoh: Andi Pratama"
                class="mt-1 block w-full rounded-lg border {{ $errors->has('name') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2 text-sm text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
            >
            @error('name')
                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- NIM & Program Studi -->
        <div class="grid gap-3.5 sm:grid-cols-2">
            <div>
                <label for="nim" class="block text-xs font-semibold text-ink-primary">NIM</label>
                <input
                    id="nim"
                    name="nim"
                    type="text"
                    value="{{ old('nim') }}"
                    required
                    placeholder="Contoh: 2300018001"
                    class="mt-1 block w-full rounded-lg border {{ $errors->has('nim') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2 text-sm tabular-nums text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
                >
                @error('nim')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="prodi_select" class="block text-xs font-semibold text-ink-primary">Program Studi</label>
                <input type="hidden" name="prodi" :value="prodiValue">
                <select
                    id="prodi_select"
                    x-model="selectedProdi"
                    required
                    class="mt-1 block w-full rounded-lg border {{ $errors->has('prodi') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2 text-sm text-ink-primary focus:outline-none focus:ring-2"
                >
                    <option value="">Pilih Program Studi</option>
                    @foreach ($prodiOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                    <option value="__custom__">Lainnya (tulis manual)...</option>
                </select>
                <div x-show="selectedProdi === '__custom__'" x-cloak class="mt-2">
                    <input
                        type="text"
                        x-model="customProdi"
                        :required="selectedProdi === '__custom__'"
                        placeholder="Masukkan nama program studi"
                        class="block w-full rounded-lg border border-border-subtle bg-white px-3.5 py-2 text-sm text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                </div>
                @error('prodi')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Email -->
        <div>
            <label for="email" class="block text-xs font-semibold text-ink-primary">Email Kampus / Pribadi</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autocomplete="email"
                placeholder="nama@mahasiswa.ac.id"
                class="mt-1 block w-full rounded-lg border {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2 text-sm text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
            >
            @error('email')
                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Password & Konfirmasi Password -->
        <div class="grid gap-3.5 sm:grid-cols-2">
            <div>
                <label for="password" class="block text-xs font-semibold text-ink-primary">Kata Sandi</label>
                <div class="relative mt-1">
                    <input
                        id="password"
                        name="password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        autocomplete="new-password"
                        placeholder="Min. 8 karakter"
                        class="block w-full rounded-lg border {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white py-2 pr-10 pl-3.5 text-sm text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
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

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-ink-primary">Konfirmasi Kata Sandi</label>
                <div class="relative mt-1">
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        :type="showConfirm ? 'text' : 'password'"
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi"
                        class="block w-full rounded-lg border border-border-subtle bg-white py-2 pr-10 pl-3.5 text-sm text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                    <button
                        type="button"
                        @click="showConfirm = !showConfirm"
                        :aria-label="showConfirm ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                        class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-ink-secondary transition-colors hover:text-ink-primary focus-visible:outline-none"
                    >
                        <svg x-show="!showConfirm" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-show="showConfirm" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <x-button type="submit" variant="primary" size="md" class="mt-2 w-full" x-bind:disabled="submitting">
            <span x-show="!submitting">Daftar Sekarang</span>
            <span x-show="submitting" x-cloak>Mendaftarkan akun...</span>
        </x-button>
    </form>

    <div class="mt-5 border-t border-border-subtle pt-4 text-center text-sm text-ink-secondary">
        Sudah punya akun?
        <a
            href="{{ route('login') }}"
            class="font-semibold text-brand-primary transition-colors hover:text-brand-secondary focus-visible:underline focus-visible:outline-none"
        >
            Masuk di sini
        </a>
    </div>
@endsection
