@extends('layouts.guest')

@section('title', 'TeamMatch — Temukan Rekan Tim Lomba yang Benar-Benar Cocok')
@section('description',
    'Platform pencarian dan rekomendasi tim kompetisi mahasiswa berbasis keahlian, minat, dan jadwal
    ketersediaan—lengkap dengan pengajuan dosen pembimbing dan ruang chat tim.')

@section('content')
    @php
        $competitionSearchIndex = $competitions
            ->map(
                fn(array $item) => [
                    'id' => $item['id'],
                    'type' => (string) ($item['competition_type'] ?? ''),
                    'haystack' => mb_strtolower(
                        trim(
                            ($item['name'] ?? '') .
                                ' ' .
                                ($item['organizer'] ?? '') .
                                ' ' .
                                ($item['competition_type'] ?? ''),
                        ),
                    ),
                ],
            )
            ->values();

        $features = [
            [
                'title' => 'Rekomendasi Dua Arah Transparan',
                'description' =>
                    'Skor kecocokan otomatis berbasis 5 parameter (keahlian, minat, jadwal, pengalaman, prodi) lengkap dengan alasan pencocokan yang jelas.',
                'icon' => 'sparkles',
            ],
            [
                'title' => 'Rekrutmen Berbasis Posisi',
                'description' =>
                    'Buka atau lamar posisi spesifik seperti Frontend, Backend, UI/UX, maupun Riset dengan pelacakan sisa kuota secara otomatis.',
                'icon' => 'users',
            ],
            [
                'title' => 'Pengajuan Dosen Pembimbing',
                'description' =>
                    'Jelajahi direktori dosen berdasarkan bidang keahlian dan status ketersediaan, lalu ajukan bimbingan langsung dari ruang manajemen tim.',
                'icon' => 'academic',
            ],
            [
                'title' => 'Chat Tim & Privasi Terjaga',
                'description' =>
                    'Ruang diskusi real-time khusus anggota tim dan dosen pembimbing tanpa menampilkan NIM, email, atau kontak pribadi di halaman publik.',
                'icon' => 'shield',
            ],
        ];

        $steps = [
            [
                'number' => '01',
                'title' => 'Daftar & Lengkapi Profil',
                'description' =>
                    'Isi keahlian, bidang minat, pengalaman, serta jadwal waktu luang hingga kelengkapan profil minimal 70%.',
            ],
            [
                'number' => '02',
                'title' => 'Pilih Lomba atau Buat Tim',
                'description' =>
                    'Telusuri katalog lomba aktif terverifikasi, lalu bergabung ke tim yang tersedia atau bentuk tim baru untuk lombamu.',
            ],
            [
                'number' => '03',
                'title' => 'Rekomendasi & Rekrutmen',
                'description' =>
                    'Tinjau skor kecocokan dua arah, kirim lamaran ke posisi target, atau undang kandidat mahasiswa terbaik ke timmu.',
            ],
            [
                'number' => '04',
                'title' => 'Ajukan Dosen & Kolaborasi',
                'description' =>
                    'Setelah anggota minimal terpenuhi, ajukan dosen pembimbing dan koordinasikan persiapan lomba di ruang chat tim.',
            ],
        ];
    @endphp

    <!-- 1. Hero Section (#beranda) -->
    <section id="beranda"
        class="relative overflow-hidden bg-[radial-gradient(ellipse_95%_70%_at_80%_0%,_rgba(187,247,208,0.6)_0%,_rgba(220,252,231,0.34)_40%,_rgba(248,250,252,0.75)_76%,_#ffffff_100%)] pt-10 pb-14 sm:pt-14 sm:pb-20">
        <!-- Architectural Grid Overlay with Soft Radial Fade -->
        <div class="pointer-events-none absolute inset-0 bg-teammatch-grid mask-radial-fade" aria-hidden="true"></div>

        <!-- Layered Organic Brand Green Accents -->
        <div class="pointer-events-none absolute -top-28 right-0 h-[28rem] w-[28rem] rounded-full bg-brand-light/45 blur-3xl"
            aria-hidden="true"></div>
        <div class="pointer-events-none absolute top-32 -left-24 h-80 w-80 rounded-full bg-brand-mint/70 blur-3xl"
            aria-hidden="true"></div>
        <div class="pointer-events-none absolute right-1/3 bottom-0 h-56 w-56 rounded-full bg-brand-primary/8 blur-3xl"
            aria-hidden="true"></div>

        <!-- Subtle Brand Wave Contours -->
        <svg class="pointer-events-none absolute right-0 bottom-0 h-72 w-full max-w-4xl text-brand-primary/[0.06]"
            viewBox="0 0 900 320" fill="none" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 320C190 245 330 270 520 175C680 95 790 60 900 18V320H0Z" fill="currentColor" />
            <path d="M180 320C360 265 510 250 690 160C780 115 845 92 900 72V320H180Z" fill="#059669"
                fill-opacity="0.08" />
        </svg>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
                <!-- Left Column: Copy & Primary CTAs -->
                <div class="lg:col-span-7">
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-brand-light bg-brand-mint px-3.5 py-1.5 text-xs font-semibold text-brand-dark shadow-2xs">
                        <span class="relative flex h-2 w-2" aria-hidden="true">
                            <span
                                class="absolute inline-flex h-full w-full animate-ping rounded-full bg-brand-primary opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-brand-primary"></span>
                        </span>
                        <span class="tabular-nums">{{ $stats['open_competitions_count'] }} lomba sedang buka
                            pendaftaran</span>
                    </div>

                    <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-ink-primary leading-[1.12] sm:text-5xl">
                        Temukan Rekan Tim Lomba yang
                        <span class="text-brand-primary">Benar-Benar Cocok.</span>
                    </h1>

                    <p class="mt-4 max-w-xl text-base leading-relaxed text-ink-secondary sm:text-lg">
                        Cocokkan keahlian, minat, dan jadwal diskusi mahasiswa dalam satu platform—lengkap dengan pengajuan
                        dosen pembimbing dan ruang chat tim.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3.5">
                        @auth
                            <x-button :href="Route::has('dashboard') ? route('dashboard') : route('landing')" variant="primary" size="lg" :pill="true">
                                <span>Buka Dashboard</span>
                                <span aria-hidden="true">&rarr;</span>
                            </x-button>
                        @else
                            <x-button :href="route('register')" variant="primary" size="lg" :pill="true">
                                <span>Mulai Sekarang</span>
                                <span aria-hidden="true">&rarr;</span>
                            </x-button>
                        @endauth

                        <x-button href="#lomba" variant="outline" size="lg" :pill="true">
                            <span>Lihat Lomba</span>
                        </x-button>
                    </div>

                    {{-- <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-ink-secondary">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                            Skor transparan 5 parameter
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                            Privasi NIM &amp; email terjaga
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                            Gratis untuk seluruh civitas kampus
                        </span>
                    </div> --}}
                </div>

                <!-- Right Column: Product Match-Score Preview Card -->
                <div class="lg:col-span-5">
                    <div
                        class="relative overflow-hidden rounded-3xl border border-brand-light/90 bg-gradient-to-br from-brand-mint via-emerald-50/90 to-brand-light/55 p-4 shadow-[0_20px_50px_-24px_rgba(20,83,45,0.28)] sm:p-5">
                        <!-- Subtle Dot Texture & Decorative Soft Wave -->
                        <div class="pointer-events-none absolute inset-0 bg-teammatch-dots opacity-45" aria-hidden="true"></div>
                        <svg class="pointer-events-none absolute right-0 bottom-0 h-32 w-48 text-brand-primary/12"
                            viewBox="0 0 200 120" fill="none" aria-hidden="true">
                            <path d="M20 120C55 72 115 70 200 22V120H20Z" fill="currentColor" />
                        </svg>

                        <div class="relative rounded-2xl border border-white/80 bg-white p-5 shadow-lg ring-1 ring-border-subtle/70">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-bold tracking-wider text-brand-secondary uppercase">
                                        Pratinjau Rekomendasi
                                    </p>
                                    <h2 class="mt-1 text-lg font-extrabold text-ink-primary">
                                        {{ $matchPreview['team_name'] }}
                                    </h2>
                                    <p class="mt-0.5 text-xs text-ink-secondary">
                                        {{ $matchPreview['competition_name'] }} &middot;
                                        {{ $matchPreview['members_summary'] }}
                                    </p>
                                </div>

                                <span
                                    class="inline-flex shrink-0 items-center gap-1 rounded-full border border-brand-light bg-brand-mint px-3 py-1 text-xs font-extrabold text-brand-dark tabular-nums">
                                    {{ $matchPreview['match_percentage'] }}% Match
                                </span>
                            </div>

                            <!-- Open Position Tags -->
                            <div class="mt-4 flex flex-wrap gap-1.5">
                                @foreach ($matchPreview['roles'] as $role)
                                    <span
                                        class="rounded-lg bg-brand-mint/75 px-2.5 py-1 text-xs font-semibold text-brand-dark">
                                        Dicari: {{ $role }}
                                    </span>
                                @endforeach
                            </div>

                            <!-- Transparent Parameter Bars -->
                            <div class="mt-4 space-y-2.5 rounded-xl bg-surface-canvas p-3.5 border border-border-subtle/70">
                                @foreach ($matchPreview['breakdown'] as $metric)
                                    <div>
                                        <div class="mb-1 flex items-center justify-between text-xs">
                                            <span class="font-medium text-ink-secondary">{{ $metric['label'] }}</span>
                                            <span
                                                class="font-bold text-ink-primary tabular-nums">{{ $metric['score'] }}%</span>
                                        </div>
                                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full bg-gradient-to-r from-brand-primary to-brand-secondary"
                                                style="width: {{ $metric['score'] }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Match Reasons -->
                            <ul class="mt-4 space-y-2 text-xs text-ink-secondary">
                                @foreach ($matchPreview['reasons'] as $reason)
                                    <li class="flex items-start gap-2">
                                        <span
                                            class="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-brand-mint text-[10px] font-bold text-brand-primary"
                                            aria-hidden="true">
                                            &#10003;
                                        </span>
                                        <span class="leading-snug text-ink-primary">{{ $reason }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div
                                class="mt-4 flex items-center justify-between border-t border-border-subtle/80 pt-3.5 text-xs">
                                <span class="inline-flex items-center gap-1.5 font-medium text-brand-dark">
                                    <span class="h-2 w-2 rounded-full bg-brand-primary" aria-hidden="true"></span>
                                    Perekrutan Terbuka
                                </span>
                                <a href="#lomba"
                                    class="font-semibold text-brand-primary transition hover:text-brand-secondary focus-visible:underline focus-visible:outline-none">
                                    Jelajahi Lomba &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Compact Stats Bar -->
            <div
                class="mt-12 rounded-2xl border border-brand-light/75 bg-white/90 px-5 py-4 shadow-[0_12px_32px_-20px_rgba(15,23,42,0.18)] backdrop-blur-md sm:mt-14 sm:px-8">
                <dl class="grid grid-cols-2 gap-4 text-center sm:grid-cols-4 sm:divide-x sm:divide-border-subtle">
                    <div class="px-2">
                        <dt class="text-xs font-medium text-ink-secondary">Lomba Aktif</dt>
                        <dd class="mt-1 text-xl font-extrabold text-brand-dark tabular-nums sm:text-2xl">
                            {{ $stats['open_competitions_count'] }}
                        </dd>
                    </div>
                    <div class="px-2">
                        <dt class="text-xs font-medium text-ink-secondary">Tim Terbentuk</dt>
                        <dd class="mt-1 text-xl font-extrabold text-ink-primary tabular-nums sm:text-2xl">
                            {{ $stats['teams_count'] }}+
                        </dd>
                    </div>
                    <div class="px-2">
                        <dt class="text-xs font-medium text-ink-secondary">Mahasiswa Terdaftar</dt>
                        <dd class="mt-1 text-xl font-extrabold text-ink-primary tabular-nums sm:text-2xl">
                            {{ $stats['students_count'] }}+
                        </dd>
                    </div>
                    <div class="px-2">
                        <dt class="text-xs font-medium text-ink-secondary">Dosen Pembimbing</dt>
                        <dd class="mt-1 text-xl font-extrabold text-ink-primary tabular-nums sm:text-2xl">
                            {{ $stats['lecturers_count'] }}
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    <!-- 2. Core Features Section (#fitur) -->
    <section id="fitur"
        class="relative overflow-hidden border-t border-border-subtle/60 bg-gradient-to-b from-white via-surface-canvas/85 to-white py-16 sm:py-20">
        <div class="pointer-events-none absolute -top-24 left-1/2 h-64 w-[36rem] -translate-x-1/2 rounded-full bg-brand-mint/35 blur-3xl"
            aria-hidden="true"></div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-xs font-bold tracking-wider text-brand-primary uppercase">Fitur Utama</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-ink-primary sm:text-3xl">
                    Dirancang Khusus untuk Kolaborasi Kompetisi Kampus
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-ink-secondary sm:text-base">
                    Tidak perlu lagi mencari anggota tim lewat grup chat yang penuh—seluruh alur pembentukan tim hingga
                    bimbingan dosen terstruktur rapi.
                </p>
            </div>

            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($features as $feature)
                    <article
                        class="flex flex-col rounded-2xl border border-border-subtle bg-white/95 p-6 shadow-xs transition duration-150 hover:-translate-y-0.5 hover:border-brand-primary/45 hover:shadow-md">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-mint text-brand-primary">
                            @if ($feature['icon'] === 'sparkles')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
                                </svg>
                            @elseif ($feature['icon'] === 'users')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                                </svg>
                            @elseif ($feature['icon'] === 'academic')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" />
                                </svg>
                            @else
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                </svg>
                            @endif
                        </div>

                        <h3 class="mt-4 text-base font-bold text-ink-primary">
                            {{ $feature['title'] }}
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-secondary">
                            {{ $feature['description'] }}
                        </p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 3. How It Works Section (#cara-kerja) -->
    <section id="cara-kerja"
        class="relative overflow-hidden border-y border-brand-light/70 bg-gradient-to-br from-surface-canvas via-brand-mint/30 to-emerald-50/45 py-16 sm:py-20">
        <!-- Precision Blueprint Dot Matrix & Subtle Wave Accent -->
        <div class="pointer-events-none absolute inset-0 bg-teammatch-dots mask-radial-fade opacity-75"
            aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-24 -bottom-24 h-72 w-72 rounded-full bg-brand-light/40 blur-3xl"
            aria-hidden="true"></div>
        <div class="pointer-events-none absolute -top-20 -left-20 h-64 w-64 rounded-full bg-brand-mint/55 blur-3xl"
            aria-hidden="true"></div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-xs font-bold tracking-wider text-brand-primary uppercase">Cara Kerja</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-ink-primary sm:text-3xl">
                    Empat Langkah Menuju Tim Kompetisi Ideal
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-ink-secondary sm:text-base">
                    Alur kerja sederhana dan terukur sejak mendaftar hingga tim siap berlaga bersama dosen pembimbing.
                </p>
            </div>

            <div class="relative mt-12">
                <!-- Desktop Connecting Line -->
                <div class="pointer-events-none absolute top-7 right-16 left-16 hidden h-px bg-brand-light lg:block"
                    aria-hidden="true"></div>

                <ol class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($steps as $step)
                        <li class="relative flex flex-col rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                            <div class="flex items-center gap-3">
                                <span
                                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-primary text-sm font-extrabold text-white shadow-xs tabular-nums">
                                    {{ $step['number'] }}
                                </span>
                                <span class="text-xs font-semibold text-brand-dark uppercase tracking-wide">
                                    Langkah {{ (int) $step['number'] }}
                                </span>
                            </div>

                            <h3 class="mt-4 text-base font-bold text-ink-primary">
                                {{ $step['title'] }}
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-ink-secondary">
                                {{ $step['description'] }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    <!-- 4. Active Competitions Section (#lomba) -->
    <section id="lomba" x-data="{
        query: '',
        selectedType: 'all',
        items: @js($competitionSearchIndex),
        isVisible(id) {
            const item = this.items.find((entry) => entry.id === id);
            if (!item) return false;
            const matchesType = this.selectedType === 'all' || item.type === this.selectedType;
            const keyword = this.query.trim().toLowerCase();
            const matchesQuery = keyword === '' || item.haystack.includes(keyword);
            return matchesType && matchesQuery;
        },
        get visibleCount() {
            return this.items.filter((entry) => this.isVisible(entry.id)).length;
        },
        resetFilters() {
            this.query = '';
            this.selectedType = 'all';
        }
    }" class="relative overflow-hidden bg-[radial-gradient(ellipse_85%_45%_at_50%_0%,_rgba(220,252,231,0.45)_0%,_rgba(248,250,252,0.45)_45%,_#ffffff_100%)] py-16 sm:py-20">
        <!-- Subtle Top Architectural Grid -->
        <div class="pointer-events-none absolute inset-x-0 top-0 h-72 bg-teammatch-grid mask-fade-bottom opacity-80"
            aria-hidden="true"></div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <p class="text-xs font-bold tracking-wider text-brand-primary uppercase">Katalog Lomba Aktif</p>
                    <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-ink-primary sm:text-3xl">
                        Kompetisi yang Sedang Buka Pendaftaran
                    </h2>
                    <p class="mt-2.5 text-sm leading-relaxed text-ink-secondary sm:text-base">
                        Temukan kompetisi aktif, periksa batas akhir pendaftaran (WIB), dan lihat jumlah tim yang masih
                        membuka rekrutmen.
                    </p>
                </div>

                <!-- Quick Search Input -->
                <div class="w-full lg:max-w-sm">
                    <label for="landing-competition-search" class="sr-only">Cari lomba aktif</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-ink-secondary">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input id="landing-competition-search" type="search" x-model="query"
                            placeholder="Cari nama lomba atau penyelenggara..."
                            class="w-full rounded-xl border border-border-subtle bg-surface-canvas py-2.5 pr-10 pl-10 text-sm text-ink-primary placeholder:text-ink-secondary transition focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-primary/25" />
                        <button type="button" x-show="query.length > 0" x-cloak @click="query = ''"
                            aria-label="Hapus kata kunci pencarian"
                            class="absolute inset-y-0 right-2.5 flex items-center rounded-lg px-1.5 text-ink-secondary transition hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path
                                    d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Filter Pills & Live Counter -->
            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle pb-4">
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter jenis kompetisi">
                    <button type="button" @click="selectedType = 'all'"
                        :class="selectedType === 'all'
                            ?
                            'bg-brand-primary text-white border-brand-primary shadow-2xs' :
                            'bg-white text-ink-secondary border-border-subtle hover:border-brand-primary/50 hover:text-brand-dark'"
                        class="cursor-pointer rounded-full border px-3.5 py-1.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2">
                        Semua Lomba
                    </button>

                    @foreach ($competitionTypes as $type)
                        <button type="button" @click="selectedType = @js($type)"
                            :class="selectedType === @js($type) ?
                                'bg-brand-primary text-white border-brand-primary shadow-2xs' :
                                'bg-white text-ink-secondary border-border-subtle hover:border-brand-primary/50 hover:text-brand-dark'"
                            class="cursor-pointer rounded-full border px-3.5 py-1.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2">
                            {{ $type }}
                        </button>
                    @endforeach
                </div>

                <p class="text-xs font-medium text-ink-secondary tabular-nums">
                    Menampilkan <span class="font-bold text-ink-primary"
                        x-text="visibleCount">{{ $competitions->count() }}</span>
                    dari {{ $competitions->count() }} lomba aktif
                </p>
            </div>

            <!-- Competition Cards Grid -->
            <div class="mt-7 grid gap-5 md:grid-cols-2 lg:grid-cols-3" x-show="visibleCount > 0">
                @foreach ($competitions as $competition)
                    <div x-show="isVisible({{ $competition['id'] }})" class="flex">
                        <x-competition-card :competition="$competition" class="w-full" />
                    </div>
                @endforeach
            </div>

            <!-- Empty Search Result State -->
            <div x-show="visibleCount === 0" x-cloak class="mt-8">
                <x-empty-state title="Lomba tidak ditemukan"
                    description="Tidak ada lomba aktif yang cocok dengan kata kunci atau kategori yang kamu pilih. Coba kata kunci lain atau tampilkan semua lomba.">
                    <x-button variant="outline" size="sm" :pill="true" @click="resetFilters()">
                        Reset Pencarian
                    </x-button>
                </x-empty-state>
            </div>

            <!-- Smart Redirect Context Note -->
            <div
                class="mt-8 flex flex-col items-start justify-between gap-3 rounded-2xl border border-brand-light/70 bg-brand-mint/45 px-5 py-4 text-xs text-brand-dark sm:flex-row sm:items-center">
                <p class="leading-relaxed">
                    <span class="font-bold">Info Akses Detail Lomba:</span>
                    Untuk menjaga privasi mahasiswa, daftar tim di setiap lomba hanya terbuka bagi akun terdaftar. Setelah
                    masuk, kamu otomatis diarahkan kembali ke halaman lomba pilihanmu.
                </p>
                <a href="{{ route('login') }}"
                    class="shrink-0 font-bold text-brand-primary underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary">
                    Masuk Sekarang &rarr;
                </a>
            </div>
        </div>
    </section>

    <!-- 5. Closing CTA Banner -->
    <section class="relative overflow-hidden bg-gradient-to-b from-white via-surface-canvas/70 to-brand-mint/35 pt-4 pb-16 sm:pb-20">
        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div
                class="relative overflow-hidden rounded-3xl border border-brand-primary/30 bg-gradient-to-br from-brand-dark via-[#115E38] to-brand-secondary px-6 py-12 text-center shadow-[0_24px_60px_-24px_rgba(20,83,45,0.55)] sm:px-12 sm:py-16">
                <!-- Subtle Dark-Surface Architectural Grid & Radial Highlight -->
                <div class="pointer-events-none absolute inset-0 bg-teammatch-grid-dark mask-radial-fade"
                    aria-hidden="true"></div>
                <div class="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full bg-brand-primary/35 blur-3xl"
                    aria-hidden="true"></div>
                <div class="pointer-events-none absolute -right-20 -bottom-24 h-72 w-72 rounded-full bg-emerald-300/20 blur-3xl"
                    aria-hidden="true"></div>

                <!-- Decorative Layered Brand Waves -->
                <svg class="pointer-events-none absolute right-0 bottom-0 h-48 w-80 text-white/10"
                    viewBox="0 0 320 180" fill="none" aria-hidden="true">
                    <path d="M0 180C75 110 175 115 320 25V180H0Z" fill="currentColor" />
                    <path d="M90 180C155 130 230 132 320 75V180H90Z" fill="#BBF7D0" fill-opacity="0.16" />
                </svg>

                <div class="relative mx-auto max-w-2xl">
                    <p
                        class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3.5 py-1 text-xs font-bold tracking-wider text-brand-mint uppercase backdrop-blur-xs">
                        Kolaborasi Lebih Mudah, Prestasi Lebih Tinggi
                    </p>
                    <h2 class="mt-4 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                        Siap Menemukan Tim Terbaik untuk Kompetisi Berikutnya?
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-emerald-100/90 sm:text-base">
                        Daftarkan akun mahasiswamu, lengkapi keahlian serta jadwal diskusi, dan biarkan TeamMatch
                        merekomendasikan rekan tim yang paling selaras.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center justify-center gap-3.5">
                        @auth
                            <a href="{{ Route::has('dashboard') ? route('dashboard') : route('landing') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-bold text-brand-dark shadow-sm transition hover:bg-brand-mint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-dark">
                                <span>Buka Dashboard</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @else
                            <a href="{{ route('register') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-bold text-brand-dark shadow-sm transition hover:bg-brand-mint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-dark">
                                <span>Daftar Gratis</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                            <a href="{{ route('login') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-full border border-white/30 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur-xs transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-dark">
                                <span>Masuk ke Akun</span>
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
