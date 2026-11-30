<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', 'TeamMatch — Platform pencarian dan rekomendasi tim kompetisi mahasiswa berbasis keahlian, minat, dan jadwal ketersediaan.')">
    <title>@yield('title', 'TeamMatch — Temukan Rekan Tim Lomba yang Benar-Benar Cocok')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="alternate icon" type="image/png" href="{{ asset('images/logo-teammatch.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-ink-primary antialiased selection:bg-brand-mint selection:text-brand-dark">
    @php
        $isLanding = request()->routeIs('landing');
        $navLinks = [
            ['id' => 'beranda', 'label' => 'Beranda', 'href' => $isLanding ? '#beranda' : route('landing') . '#beranda'],
            ['id' => 'fitur', 'label' => 'Fitur Utama', 'href' => $isLanding ? '#fitur' : route('landing') . '#fitur'],
            ['id' => 'cara-kerja', 'label' => 'Cara Kerja', 'href' => $isLanding ? '#cara-kerja' : route('landing') . '#cara-kerja'],
            ['id' => 'lomba', 'label' => 'Lomba', 'href' => $isLanding ? '#lomba' : route('landing') . '#lomba'],
        ];
    @endphp

    <!-- Sticky Public Navbar -->
    <header
        x-data="{
            mobileMenuOpen: false,
            scrolled: false,
            activeSection: '{{ $isLanding ? 'beranda' : '' }}',
            updateScrollState() {
                this.scrolled = window.scrollY > 8;
                @if ($isLanding)
                const ids = ['beranda', 'fitur', 'cara-kerja', 'lomba'];
                const offset = 140;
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
        :class="scrolled ? 'shadow-xs border-border-subtle/90' : 'border-border-subtle/70'"
        class="sticky top-0 z-40 border-b bg-white/95 backdrop-blur-md transition-shadow duration-200"
    >
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a
                href="{{ route('landing') }}"
                class="rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                aria-label="Beranda TeamMatch"
            >
                <x-brand-logo />
            </a>

            <!-- Desktop Navigation -->
            <nav class="hidden items-center gap-7 md:flex" aria-label="Navigasi Utama">
                @foreach ($navLinks as $item)
                    <a
                        href="{{ $item['href'] }}"
                        @click="activeSection = '{{ $item['id'] }}'"
                        :class="activeSection === '{{ $item['id'] }}'
                            ? 'text-brand-dark after:scale-x-100'
                            : 'text-ink-secondary hover:text-brand-dark after:scale-x-0 hover:after:scale-x-100'"
                        class="relative py-1.5 text-sm font-semibold transition-colors after:absolute after:inset-x-0 after:-bottom-0.5 after:h-0.5 after:origin-left after:rounded-full after:bg-brand-primary after:transition-transform after:duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <!-- Desktop Auth CTA -->
            <div class="hidden items-center gap-3 md:flex">
                @auth
                    <x-button
                        :href="Route::has('dashboard') ? route('dashboard') : route('landing')"
                        variant="primary"
                        size="sm"
                        :pill="true"
                    >
                        <span>Buka Dashboard</span>
                        <span aria-hidden="true">&rarr;</span>
                    </x-button>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="rounded-lg px-3 py-2 text-sm font-semibold text-ink-primary transition-colors hover:text-brand-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                    >
                        Masuk
                    </a>
                    <x-button :href="route('register')" variant="primary" size="sm" :pill="true">
                        Daftar
                    </x-button>
                @endauth
            </div>

            <!-- Mobile Hamburger Button -->
            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                :aria-expanded="mobileMenuOpen.toString()"
                aria-controls="mobile-nav-menu"
                aria-label="Buka menu navigasi"
                class="inline-flex items-center justify-center rounded-xl border border-border-subtle p-2 text-ink-secondary transition hover:bg-surface-canvas hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary md:hidden"
            >
                <svg x-show="!mobileMenuOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
                <svg x-show="mobileMenuOpen" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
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
                            ? 'bg-brand-mint/70 text-brand-dark'
                            : 'text-ink-secondary hover:bg-brand-mint/50 hover:text-brand-dark'"
                        class="rounded-xl px-3 py-2.5 text-sm font-semibold transition"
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
                    <x-button :href="route('login')" variant="secondary" size="md" :pill="true" class="w-full">
                        Masuk
                    </x-button>
                    <x-button :href="route('register')" variant="primary" size="md" :pill="true" class="w-full">
                        Daftar Gratis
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

    <!-- Dark Green Brand Footer -->
    <footer class="bg-brand-dark text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-10 md:grid-cols-12">
                <div class="md:col-span-5">
                    <a href="{{ route('landing') }}" class="inline-flex rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light focus-visible:ring-offset-2 focus-visible:ring-offset-brand-dark">
                        <x-brand-logo variant="light" />
                    </a>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-emerald-100/85">
                        Kolaborasi Lebih Mudah, Prestasi Lebih Tinggi. Platform pencarian dan rekomendasi tim kompetisi mahasiswa berbasis keahlian, minat, dan jadwal ketersediaan.
                    </p>
                </div>

                <div class="md:col-span-3">
                    <h2 class="text-xs font-bold tracking-wider text-brand-light uppercase">Navigasi</h2>
                    <ul class="mt-3.5 space-y-2.5 text-sm text-emerald-100/85">
                        @foreach ($navLinks as $item)
                            <li>
                                <a href="{{ $item['href'] }}" class="transition hover:text-white focus-visible:underline focus-visible:outline-none">
                                    {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="md:col-span-4">
                    <h2 class="text-xs font-bold tracking-wider text-brand-light uppercase">Pengelola Platform</h2>
                    <ul class="mt-3.5 space-y-2.5 text-sm text-emerald-100/85">
                        <li>Kemahasiswaan &amp; Pusat Kompetisi Kampus</li>
                        <li>Dukungan: <span class="font-medium text-white">support@teammatch.ac.id</span></li>
                        <li>Jam Layanan: Senin – Jumat, 08:00 – 16:00 WIB</li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-white/15 pt-6 text-xs text-emerald-100/75 sm:flex-row">
                <p>&copy; {{ now()->year }} TeamMatch. Seluruh hak cipta dilindungi.</p>
                <p>Privasi data mahasiswa terlindungi — tanpa eksposur NIM &amp; email publik.</p>
            </div>
        </div>
    </footer>
</body>
</html>
