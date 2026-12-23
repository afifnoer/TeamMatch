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
    <!-- Global Flash Toast -->
    <x-toast />

    <!-- Main Centered Framed Split Card Container -->
    <main class="flex flex-1 flex-col items-center justify-center px-4 py-8 sm:px-6 lg:py-10">
        <!-- Mobile Brand Header (Shown below lg where left brand panel is hidden) -->
        <div class="mb-6 flex flex-col items-center text-center lg:hidden">
            <a
                href="{{ route('landing') }}"
                class="inline-flex rounded-xl p-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                aria-label="Kembali ke Beranda TeamMatch"
            >
                <x-brand-logo />
            </a>
        </div>

        <!-- Framed 2-Column Split Card -->
        <div class="grid w-full max-w-5xl overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-sm lg:grid-cols-12">
            <!-- Left Panel: TeamMatch Identity (Desktop only) -->
            <section
                aria-label="Tentang TeamMatch"
                class="relative hidden flex-col justify-between overflow-hidden bg-brand-dark p-10 text-white lg:col-span-6 lg:flex xl:p-11"
            >
                <!-- Subtle Dot Texture & Soft Ambient Glow -->
                <div
                    class="pointer-events-none absolute inset-0 opacity-70"
                    style="background-image: radial-gradient(rgba(187, 247, 208, 0.14) 1px, transparent 1px); background-size: 22px 22px;"
                    aria-hidden="true"
                ></div>
                <div class="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full bg-brand-primary/20 blur-3xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -right-20 -bottom-24 h-72 w-72 rounded-full bg-brand-secondary/20 blur-3xl" aria-hidden="true"></div>

                <!-- Brand Top Bar -->
                <div class="relative z-10 flex items-center justify-between gap-3">
                    <a
                        href="{{ route('landing') }}"
                        class="inline-flex rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light focus-visible:ring-offset-2 focus-visible:ring-offset-brand-dark"
                        aria-label="Kembali ke Beranda TeamMatch"
                    >
                        <x-brand-logo variant="light" size="sm" />
                    </a>
                    <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-medium text-brand-mint">
                        Platform Lomba Kampus
                    </span>
                </div>

                <!-- Center Minimal Editorial Content -->
                <div class="relative z-10 my-10">
                    @yield('showcase')
                </div>

                <!-- Bottom Strip -->
                <div class="relative z-10 flex items-center justify-between border-t border-white/15 pt-4 text-xs text-brand-mint/75">
                    <span>Portal Mahasiswa &middot; Dosen &middot; Admin</span>
                </div>
            </section>

            <!-- Right Panel: Auth Form -->
            <section class="flex flex-col justify-center p-7 sm:p-10 lg:col-span-6 xl:p-11">
                @yield('content')
            </section>
        </div>

        <!-- Back to Landing Link -->
        <div class="mt-6 text-center">
            <a
                href="{{ route('landing') }}"
                class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-ink-secondary transition-colors hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke Beranda TeamMatch</span>
            </a>
        </div>
    </main>

    <footer class="px-4 py-4 text-center text-xs text-ink-secondary">
        &copy; {{ now()->year }} TeamMatch &middot; Kolaborasi Lebih Mudah, Prestasi Lebih Tinggi
    </footer>
</body>
</html>
