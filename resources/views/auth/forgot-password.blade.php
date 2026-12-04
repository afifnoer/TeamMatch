@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi — TeamMatch')
@section('subtitle', 'Kami akan mengirimkan tautan aman untuk mengatur ulang kata sandi Anda')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-tight text-ink-primary">Lupa Kata Sandi?</h1>
        <p class="mt-1 text-sm text-ink-secondary">
            Masukkan email yang terdaftar pada akun TeamMatch Anda untuk menerima tautan reset kata sandi.
        </p>
    </div>

    <form
        method="POST"
        action="{{ route('password.email') }}"
        x-data="{ submitting: false }"
        @submit="submitting = true"
        class="space-y-4"
    >
        @csrf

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
                class="mt-1.5 block w-full rounded-xl border {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
            >
            @error('email')
                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <x-button type="submit" variant="primary" size="md" class="w-full" x-bind:disabled="submitting">
            <span x-show="!submitting">Kirim Tautan Reset Kata Sandi</span>
            <span x-show="submitting" x-cloak>Mengirim tautan...</span>
        </x-button>
    </form>

    <div class="mt-6 border-t border-border-subtle pt-5 text-center text-sm text-ink-secondary">
        Ingat kata sandi Anda?
        <a
            href="{{ route('login') }}"
            class="font-semibold text-brand-primary transition hover:text-brand-secondary focus-visible:underline focus-visible:outline-none"
        >
            Kembali ke halaman Masuk
        </a>
    </div>
@endsection
