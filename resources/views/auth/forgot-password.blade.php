@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi — TeamMatch')
@section('subtitle', 'Kami akan mengirimkan kode OTP 6 digit ke email terdaftar Anda')

@section('content')
    @include('auth.partials.reset-stepper', ['currentStep' => 1])

    <div class="mb-5">
        <h1 class="text-xl font-bold tracking-tight text-ink-primary">Lupa Kata Sandi?</h1>
        <p class="mt-1 text-sm leading-relaxed text-ink-secondary">
            Masukkan alamat email yang terdaftar pada akun TeamMatch Anda. Kami akan mengirimkan kode OTP 6 digit yang berlaku selama 5 menit.
        </p>
    </div>

    @if (session('error'))
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-3 text-xs leading-relaxed text-red-700">
            <p class="font-semibold text-red-800">Pengiriman Email Gagal</p>
            <p class="mt-0.5">{{ session('error') }}</p>
        </div>
    @elseif (session('warning'))
        <div role="alert" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs leading-relaxed text-amber-800">
            {{ session('warning') }}
        </div>
    @endif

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
            <span x-show="!submitting">Kirim Kode OTP</span>
            <span x-show="submitting" x-cloak>Mengirim kode OTP...</span>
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
