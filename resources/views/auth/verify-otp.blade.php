@extends('layouts.auth')

@section('title', 'Verifikasi Kode OTP — TeamMatch')
@section('subtitle', 'Masukkan kode verifikasi 6 digit yang telah dikirim ke email Anda')

@section('content')
    @include('auth.partials.reset-stepper', ['currentStep' => 2])

    <div class="mb-5">
        <h1 class="text-xl font-bold tracking-tight text-ink-primary">Verifikasi Kode OTP</h1>
        <p class="mt-1 text-sm leading-relaxed text-ink-secondary">
            Masukkan 6 digit kode OTP yang telah dikirim ke alamat email berikut:
        </p>

        <div class="mt-3 flex items-center justify-between gap-2 rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2.5">
            <span class="truncate text-xs font-semibold text-ink-primary">{{ $email }}</span>
            <a
                href="{{ route('password.request') }}"
                class="shrink-0 text-xs font-semibold text-brand-primary transition hover:text-brand-secondary focus-visible:underline focus-visible:outline-none"
            >
                Ganti email
            </a>
        </div>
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
        action="{{ route('password.otp.verify') }}"
        x-data="{
            digits: ['', '', '', '', '', ''],
            submitting: false,
            get otpCode() {
                return this.digits.join('');
            },
            get isComplete() {
                return /^\d{6}$/.test(this.otpCode);
            },
            handleInput(index, event) {
                const cleaned = (event.target.value || '').replace(/\D/g, '');
                if (!cleaned) {
                    this.digits[index] = '';
                    return;
                }
                if (cleaned.length > 1) {
                    this.fillFrom(index, cleaned);
                    return;
                }
                this.digits[index] = cleaned;
                event.target.value = cleaned;
                if (index < 5) {
                    this.$refs['otp_' + (index + 1)]?.focus();
                }
            },
            handleKeydown(index, event) {
                if (event.key === 'Backspace' && !this.digits[index] && index > 0) {
                    this.digits[index - 1] = '';
                    this.$refs['otp_' + (index - 1)]?.focus();
                } else if (event.key === 'ArrowLeft' && index > 0) {
                    this.$refs['otp_' + (index - 1)]?.focus();
                } else if (event.key === 'ArrowRight' && index < 5) {
                    this.$refs['otp_' + (index + 1)]?.focus();
                }
            },
            handlePaste(event) {
                event.preventDefault();
                const text = (event.clipboardData || window.clipboardData).getData('text') || '';
                const cleaned = text.replace(/\D/g, '').slice(0, 6);
                if (!cleaned) return;
                this.fillFrom(0, cleaned);
            },
            fillFrom(startIndex, cleaned) {
                const chars = cleaned.split('');
                let lastIndex = startIndex;
                for (let i = 0; i < chars.length && (startIndex + i) < 6; i++) {
                    this.digits[startIndex + i] = chars[i];
                    lastIndex = startIndex + i;
                }
                this.$nextTick(() => {
                    const nextFocus = Math.min(lastIndex + 1, 5);
                    this.$refs['otp_' + nextFocus]?.focus();
                });
            }
        }"
        @submit="if (!isComplete) { $event.preventDefault(); return; } submitting = true"
        class="space-y-4"
    >
        @csrf
        <input type="hidden" name="otp" :value="otpCode">

        <div>
            <label for="otp-digit-0" class="block text-xs font-semibold text-ink-primary">Kode OTP (6 Digit)</label>
            <div
                class="mt-2 grid grid-cols-6 gap-2 sm:gap-2.5"
                @paste="handlePaste($event)"
            >
                @for ($i = 0; $i < 6; $i++)
                    <input
                        id="otp-digit-{{ $i }}"
                        x-ref="otp_{{ $i }}"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="6"
                        @if ($i === 0) autocomplete="one-time-code" autofocus @else autocomplete="off" @endif
                        aria-label="Digit OTP ke-{{ $i + 1 }}"
                        x-model="digits[{{ $i }}]"
                        @input="handleInput({{ $i }}, $event)"
                        @keydown="handleKeydown({{ $i }}, $event)"
                        @focus="$event.target.select()"
                        class="h-12 w-full rounded-xl border {{ $errors->has('otp') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white text-center font-mono text-lg font-bold tabular-nums text-ink-primary transition focus:outline-none focus:ring-2"
                    >
                @endfor
            </div>

            @error('otp')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror

            <p class="mt-2 text-xs text-ink-secondary">
                Kode berlaku selama <span class="font-semibold text-ink-primary">{{ $otpTtlMinutes }} menit</span> dan hanya dapat digunakan satu kali.
            </p>
        </div>

        <x-button
            type="submit"
            variant="primary"
            size="md"
            class="w-full"
            x-bind:disabled="submitting || !isComplete"
        >
            <span x-show="!submitting">Verifikasi Kode OTP</span>
            <span x-show="submitting" x-cloak>Memverifikasi...</span>
        </x-button>
    </form>

    <!-- Resend OTP with 60s Server-Synced Cooldown -->
    <div
        x-data="{
            cooldown: {{ (int) $cooldownRemaining }},
            resending: false,
            timer: null,
            init() {
                if (this.cooldown > 0) {
                    this.startCountdown();
                }
            },
            startCountdown() {
                if (this.timer) clearInterval(this.timer);
                this.timer = setInterval(() => {
                    if (this.cooldown > 0) {
                        this.cooldown--;
                    } else {
                        clearInterval(this.timer);
                        this.timer = null;
                    }
                }, 1000);
            }
        }"
        class="mt-5 rounded-xl border border-border-subtle bg-surface-canvas px-4 py-3.5 text-center"
    >
        <p class="text-xs text-ink-secondary">
            Belum menerima email? Periksa folder <span class="font-medium text-ink-primary">Spam</span> atau kirim ulang kode.
        </p>

        <form
            method="POST"
            action="{{ route('password.otp.resend') }}"
            @submit="if (cooldown > 0 || resending) { $event.preventDefault(); return; } resending = true"
            class="mt-2.5"
        >
            @csrf
            <button
                type="submit"
                :disabled="cooldown > 0 || resending"
                :class="cooldown > 0 || resending
                    ? 'cursor-not-allowed text-ink-secondary opacity-70'
                    : 'cursor-pointer text-brand-primary hover:text-brand-secondary'"
                class="inline-flex items-center justify-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <span x-show="!resending && cooldown > 0" x-cloak>
                    Kirim ulang OTP dalam <span class="tabular-nums font-bold text-ink-primary" x-text="cooldown"></span> detik
                </span>
                <span x-show="!resending && cooldown <= 0">
                    Kirim Ulang Kode OTP
                </span>
                <span x-show="resending" x-cloak>
                    Mengirim ulang kode...
                </span>
            </button>
        </form>
    </div>

    <div class="mt-5 border-t border-border-subtle pt-4 text-center text-sm text-ink-secondary">
        <a
            href="{{ route('login') }}"
            class="font-semibold text-brand-primary transition hover:text-brand-secondary focus-visible:underline focus-visible:outline-none"
        >
            Kembali ke halaman Masuk
        </a>
    </div>
@endsection
