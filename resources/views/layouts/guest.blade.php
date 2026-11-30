<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', 'TeamMatch membantu mahasiswa menemukan anggota tim yang tepat untuk kompetisi dan proyek dengan mudah, cepat, dan cerdas.')">
    <title>@yield('title', 'TeamMatch — Temukan Rekan Tim Terbaik untuk Kompetisi & Proyekmu')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="alternate icon" type="image/png" href="{{ asset('images/logo-teammatch.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-ink-primary antialiased selection:bg-brand-mint selection:text-brand-dark">
    @php
        $isLanding = request()->routeIs('landing');
        $navLinks = [
            ['id' => 'beranda', 'label' => 'Beranda', 'href' => $isLanding ? '#beranda' : route('landing') . '#beranda'],
            ['id' => 'lomba', 'label' => 'Kompetisi', 'href' => $isLanding ? '#lomba' : route('landing') . '#lomba'],
            ['id' => 'fitur', 'label' => 'Fitur', 'href' => $isLanding ? '#fitur' : route('landing') . '#fitur'],
            ['id' => 'tentang', 'label' => 'Tentang', 'href' => $isLanding ? '#tentang' : route('landing') . '#tentang'],
        ];
    @endphp

    <!-- Clean Public Navbar (Blends seamlessly into Hero top, elevates on scroll) -->
    <header
        x-data="{
            mobileMenuOpen: false,
            scrolled: false,
            activeSection: '{{ $isLanding ? 'beranda' : '' }}',
            updateScrollState() {
                this.scrolled = window.scrollY > 12;
                @if ($isLanding)
                const ids = ['beranda', 'lomba', 'fitur', 'tentang'];
                const offset = 160;
                let current = 'beranda';
                for (const id of ids) {
                    const el = document.getElementById(id);
                    if (el && el.getBoundingClientRect().top <= offset) {
                        current = id;
                    }
                }
                this.activeSection = current;
                @endif
            }
        }"
        x-init="updateScrollState()"
        @scroll.window.passive="updateScrollState()"
        :class="scrolled || mobileMenuOpen
            ? 'border-border-subtle/80 bg-white/95 shadow-2xs backdrop-blur-md'
            : 'border-transparent bg-transparent'"
        class="fixed inset-x-0 top-0 z-40 border-b transition-all duration-200"
    >
        <div class="mx-auto grid h-20 max-w-7xl grid-cols-2 items-center px-4 sm:px-6 md:grid-cols-12 lg:px-8">
            <!-- Left: Brand Logo -->
            <div class="md:col-span-3">
                <a
                    href="{{ route('landing') }}"
                    class="inline-flex rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                    aria-label="Beranda TeamMatch"
                >
                    <x-brand-logo />
                </a>
            </div>

            <!-- Center: Restrained Navigation Links -->
            <nav class="hidden items-center justify-center gap-9 md:col-span-6 md:flex" aria-label="Navigasi Utama">
                @foreach ($navLinks as $item)
                    <a
                        href="{{ $item['href'] }}"
                        @click="activeSection = '{{ $item['id'] }}'"
                        :class="activeSection === '{{ $item['id'] }}'
                            ? 'text-brand-primary after:scale-x-100'
                            : 'text-ink-primary/75 hover:text-ink-primary after:scale-x-0 hover:after:scale-x-100'"
                        class="relative py-2 text-[15px] font-semibold tracking-[-0.01em] transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-[2.5px] after:origin-center after:rounded-full after:bg-brand-primary after:transition-transform after:duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <!-- Right: Single Primary Action Pill (Matches Brand Showcase Board) -->
            <div class="hidden items-center justify-end md:col-span-3 md:flex">
                @auth
                    <x-button
                        :href="Route::has('dashboard') ? route('dashboard') : route('landing')"
                        variant="primary"
                        size="md"
                        :pill="true"
                        class="px-6 py-2.5 text-sm font-semibold"
                    >
                        <span>Buka Dashboard</span>
                        <span aria-hidden="true">&rarr;</span>
                    </x-button>
                @else
                    <x-button
                        :href="route('login')"
                        variant="primary"
                        size="md"
                        :pill="true"
                        class="px-6 py-2.5 text-sm font-semibold shadow-xs"
                    >
                        <span>Masuk</span>
                        <span aria-hidden="true">&rarr;</span>
                    </x-button>
                @endauth
            </div>

            <!-- Mobile Hamburger Button -->
            <div class="flex items-center justify-end md:hidden">
                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen.toString()"
                    aria-controls="mobile-nav-menu"
                    aria-label="Buka menu navigasi"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-border-subtle/90 bg-white/90 text-ink-primary transition hover:bg-surface-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                >
                    <svg x-show="!mobileMenuOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <svg x-show="mobileMenuOpen" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Dropdown Navigation -->
        <div
            id="mobile-nav-menu"
            x-show="mobileMenuOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="border-t border-border-subtle bg-white px-4 pt-3 pb-4 shadow-md md:hidden"
        >
            <nav class="flex flex-col space-y-1" aria-label="Navigasi Mobile">
                @foreach ($navLinks as $item)
                    <a
                        href="{{ $item['href'] }}"
                        @click="activeSection = '{{ $item['id'] }}'; mobileMenuOpen = false"
                        :class="activeSection === '{{ $item['id'] }}'
                            ? 'bg-brand-mint/75 text-brand-dark'
                            : 'text-ink-secondary hover:bg-surface-canvas hover:text-ink-primary'"
                        class="rounded-xl px-3.5 py-2.5 text-sm font-semibold transition"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="mt-3 flex flex-col gap-2 border-t border-border-subtle pt-3">
                @auth
                    <x-button
                        :href="Route::has('dashboard') ? route('dashboard') : route('landing')"
                        variant="primary"
                        size="md"
                        :pill="true"
                        class="w-full"
                    >
                        Buka Dashboard &rarr;
                    </x-button>
                @else
                    <x-button :href="route('login')" variant="primary" size="md" :pill="true" class="w-full">
                        <span>Masuk</span>
                        <span aria-hidden="true">&rarr;</span>
                    </x-button>
                    <x-button :href="route('register')" variant="secondary" size="md" :pill="true" class="w-full border-slate-300">
                        Daftar Akun Mahasiswa
                    </x-button>
                @endauth
            </div>
        </div>
    </header>

    <!-- Global Flash Toast -->
    <x-toast />

    <!-- Main Content -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Sleek Dark Green Brand Footer -->
    <footer class="bg-brand-dark text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-8 border-b border-white/15 pb-8 md:flex-row md:items-center">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-5">
                    <a href="{{ route('landing') }}" class="inline-flex rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light focus-visible:ring-offset-2 focus-visible:ring-offset-brand-dark">
                        <x-brand-logo variant="light" />
                    </a>
                    <span class="hidden h-5 w-px bg-white/25 sm:inline-block" aria-hidden="true"></span>
                    <p class="text-sm font-medium text-emerald-100/90">
                        Kolaborasi Lebih Mudah, Prestasi Lebih Tinggi
                    </p>
                </div>

                <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-emerald-100/80" aria-label="Navigasi Footer">
                    @foreach ($navLinks as $item)
                        <a href="{{ $item['href'] }}" class="transition hover:text-white focus-visible:underline focus-visible:outline-none">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                    <span class="hidden h-3.5 w-px bg-white/20 sm:inline-block" aria-hidden="true"></span>
                    <span class="text-emerald-100/90">support@teammatch.ac.id</span>
                </nav>
            </div>

            <div class="mt-6 flex flex-col items-start justify-between gap-2 text-xs text-emerald-100/65 sm:flex-row sm:items-center">
                <p>&copy; {{ now()->year }} TeamMatch — Kemahasiswaan &amp; Pusat Kompetisi Kampus.</p>
                <p>Privasi data mahasiswa terlindungi — tanpa eksposur NIM &amp; email publik.</p>
            </div>
        </div>
    </footer>
</body>
</html>
