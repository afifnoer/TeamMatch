@extends('layouts.auth')

@section('title', 'Atur Ulang Kata Sandi — TeamMatch')
@section('subtitle', 'Buat kata sandi baru yang kuat untuk melindungi akun Anda')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-tight text-ink-primary">Atur Ulang Kata Sandi</h1>
        <p class="mt-1 text-sm text-ink-secondary">
            Setelah disimpan, seluruh sesi login lama Anda di perangkat lain akan otomatis dihentikan.
        </p>
    </div>

    <form
        method="POST"
        action="{{ route('password.update') }}"
        x-data="{ showPassword: false, showConfirm: false, submitting: false }"
        @submit="submitting = true"
        class="space-y-4"
    >
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <!-- Email -->
        <div>
            <label for="email" class="block text-xs font-semibold text-ink-primary">Alamat Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $email) }}"
                required
                autofocus
                autocomplete="email"
                class="mt-1.5 block w-full rounded-xl border {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
            >
            @error('email')
                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- New Password -->
        <div>
            <label for="password" class="block text-xs font-semibold text-ink-primary">Kata Sandi Baru</label>
            <div class="relative mt-1.5">
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    required
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter (huruf & angka)"
                    class="block w-full rounded-xl border {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white py-2.5 pr-10 pl-3.5 text-sm text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
                >
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-ink-secondary hover:text-ink-primary focus-visible:outline-none"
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

        <!-- Confirm New Password -->
        <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-ink-primary">Konfirmasi Kata Sandi Baru</label>
            <div class="relative mt-1.5">
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    :type="showConfirm ? 'text' : 'password'"
                    required
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi baru"
                    class="block w-full rounded-xl border border-border-subtle bg-white py-2.5 pr-10 pl-3.5 text-sm text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                >
                <button
                    type="button"
                    @click="showConfirm = !showConfirm"
                    :aria-label="showConfirm ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-ink-secondary hover:text-ink-primary focus-visible:outline-none"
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

        <x-button type="submit" variant="primary" size="md" class="w-full" x-bind:disabled="submitting">
            <span x-show="!submitting">Simpan Kata Sandi Baru</span>
            <span x-show="submitting" x-cloak>Menyimpan...</span>
        </x-button>
    </form>
@endsection
