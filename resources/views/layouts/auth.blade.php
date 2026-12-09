<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi — TeamMatch')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="alternate icon" type="image/png" href="{{ asset('images/logo-teammatch.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative flex min-h-screen flex-col justify-between overflow-x-hidden bg-surface-canvas font-sans text-ink-primary antialiased selection:bg-brand-mint selection:text-brand-dark">
    <!-- Subtle Bottom Green Wave Accent (DESIGN §5.2) -->
    <div class="pointer-events-none fixed inset-x-0 bottom-0 -z-10 overflow-hidden" aria-hidden="true">
        <svg viewBox="0 0 1440 220" fill="none" xmlns="http://www.w3.org/2000/svg" class="h-36 w-full sm:h-48" preserveAspectRatio="none">
            <path d="M0 118C240 42 460 184 720 128C980 72 1210 14 1440 84V220H0V118Z" fill="#DCFCE7" fill-opacity="0.72" />
            <path d="M0 156C290 96 540 206 830 148C1080 98 1280 76 1440 116V220H0V156Z" fill="#BBF7D0" fill-opacity="0.45" />
        </svg>
    </div>

    <!-- Global Flash Toast -->
    <x-toast />

    <!-- Main Centered Auth Card Container -->
    <main class="flex flex-1 flex-col items-center justify-center px-4 py-10 sm:px-6">
        <div class="w-full max-w-md">
            <!-- Brand Header -->
            <div class="mb-6 flex flex-col items-center text-center">
                <a
                    href="{{ route('landing') }}"
                    class="inline-flex rounded-xl p-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                    aria-label="Kembali ke Beranda TeamMatch"
                >
                    <x-brand-logo />
                </a>
                @hasSection('subtitle')
                    <p class="mt-2.5 text-sm text-ink-secondary">@yield('subtitle')</p>
                @endif
            </div>

            <!-- Centered Card -->
            <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-sm sm:p-8">
                @yield('content')
            </div>

            <!-- Back to Landing Link -->
            <div class="mt-6 text-center">
                <a
                    href="{{ route('landing') }}"
                    class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-ink-secondary transition hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                >
                    <span aria-hidden="true">&larr;</span>
                    <span>Kembali ke Beranda TeamMatch</span>
                </a>
            </div>
        </div>
    </main>

    <footer class="px-4 py-4 text-center text-xs text-ink-secondary">
        &copy; {{ now()->year }} TeamMatch &middot; Kolaborasi Lebih Mudah, Prestasi Lebih Tinggi
    </footer>
</body>
</html>
