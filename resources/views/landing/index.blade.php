@extends('layouts.guest')

@section('title', 'TeamMatch — Temukan Rekan Tim Terbaik untuk Kompetisi & Proyekmu')
@section('description', 'TeamMatch membantu mahasiswa menemukan anggota tim yang tepat untuk kompetisi dan proyek dengan mudah, cepat, dan cerdas.')

@section('content')
    @php
        $competitionSearchIndex = $competitions
            ->map(fn (array $item) => [
                'id' => $item['id'],
                'type' => (string) ($item['competition_type'] ?? ''),
                'haystack' => mb_strtolower(
                    trim(($item['name'] ?? '') . ' ' . ($item['organizer'] ?? '') . ' ' . ($item['competition_type'] ?? ''))
                ),
            ])
            ->values();

        $features = [
            [
                'title' => 'Rekomendasi dua arah yang transparan',
                'description' => 'Skor kecocokan 5 parameter (keahlian, minat, jadwal, pengalaman, prodi) tampil lengkap bersama alasan pencocokan.',
            ],
            [
                'title' => 'Rekrutmen berbasis posisi spesifik',
                'description' => 'Buka atau lamar peran seperti Frontend, Backend, UI/UX, atau Riset dengan pelacakan sisa kuota otomatis.',
            ],
            [
                'title' => 'Direktori & pengajuan dosen pembimbing',
                'description' => 'Pilih dosen sesuai bidang riset dan status ketersediaan langsung dari halaman manajemen tim.',
            ],
            [
                'title' => 'Ruang chat tim dengan privasi terjaga',
                'description' => 'Diskusi real-time khusus anggota dan dosen pembimbing tanpa menampilkan NIM maupun email di halaman publik.',
            ],
        ];

        $steps = [
            [
                'number' => '01',
                'title' => 'Lengkapi profil mahasiswa',
                'description' => 'Tambahkan keahlian, bidang minat, pengalaman, dan jadwal luang hingga kelengkapan mencapai minimal 70%.',
            ],
            [
                'number' => '02',
                'title' => 'Pilih kompetisi atau buat tim',
                'description' => 'Telusuri lomba aktif terverifikasi, lalu bergabung ke tim yang tersedia atau bentuk tim baru.',
            ],
            [
                'number' => '03',
                'title' => 'Cocokkan & rekrut anggota',
                'description' => 'Gunakan skor rekomendasi otomatis untuk melamar posisi terbuka atau mengundang kandidat terbaik.',
            ],
            [
                'number' => '04',
                'title' => 'Ajukan pembimbing & kolaborasi',
                'description' => 'Ajukan dosen pembimbing setelah anggota minimal terpenuhi dan mulai koordinasi di ruang chat tim.',
            ],
        ];
    @endphp

    <!-- 1. Hero Section (#beranda) — Clean Editorial Composition Matching Brand Showcase Board -->
    <section id="beranda" class="relative overflow-hidden border-b border-border-subtle/70 bg-white pt-24 sm:pt-28 lg:pt-24">
        <!-- Organic Brand Wave Background Flowing Behind Right Column & Header Top-Right -->
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <img
                src="{{ asset('images/hero-waves-bg.png') }}"
                alt=""
                style="mask-image: linear-gradient(to right, transparent 0%, rgba(0, 0, 0, 0.35) 28%, black 56%); -webkit-mask-image: linear-gradient(to right, transparent 0%, rgba(0, 0, 0, 0.35) 28%, black 56%);"
                class="absolute right-0 bottom-0 h-full w-full object-cover object-right-bottom opacity-80 lg:w-[74%] lg:opacity-95"
            />
        </div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid min-h-[520px] items-end gap-10 lg:min-h-[580px] lg:grid-cols-12 lg:gap-8">
                <!-- Left Column: Authoritative Typography & Dual Pill CTAs (No Cluttered Eyebrow Pill) -->
                <div class="pb-4 lg:col-span-6 lg:self-center lg:py-16">
                    <h1 class="text-4xl font-extrabold tracking-[-0.03em] text-ink-primary leading-[1.09] sm:text-5xl lg:text-[3.5rem]">
                        Temukan Rekan Tim<br>
                        Terbaik untuk<br>
                        <span class="text-brand-primary">Kompetisi &amp; Proyekmu</span>
                    </h1>

                    <p class="mt-6 max-w-[29rem] text-base leading-[1.65] text-ink-secondary sm:text-[17px]">
                        TeamMatch membantu mahasiswa menemukan anggota tim yang tepat dengan mudah, cepat, dan cerdas.
                    </p>

                    <div class="mt-9 flex flex-wrap items-center gap-3.5">
                        @auth
                            <a
                                href="{{ Route::has('dashboard') ? route('dashboard') : route('landing') }}"
                                class="inline-flex items-center justify-center gap-2.5 rounded-full border border-brand-primary bg-brand-primary px-7 py-3.5 text-[15px] font-bold text-white shadow-[0_10px_24px_-10px_rgba(22,163,74,0.65)] transition hover:bg-brand-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                            >
                                <span>Buka Dashboard</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @else
                            <a
                                href="{{ route('register') }}"
                                class="inline-flex items-center justify-center gap-2.5 rounded-full border border-brand-primary bg-brand-primary px-7 py-3.5 text-[15px] font-bold text-white shadow-[0_10px_24px_-10px_rgba(22,163,74,0.65)] transition hover:bg-brand-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                            >
                                <span>Mulai Sekarang</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @endauth

                        <a
                            href="#fitur"
                            class="inline-flex items-center justify-center gap-2.5 rounded-full border border-brand-dark/30 bg-white/95 px-6 py-3.5 text-[15px] font-semibold text-brand-dark transition hover:border-brand-primary hover:bg-brand-mint/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                        >
                            <svg class="h-3.5 w-3.5 text-brand-dark" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                <path d="M4 2.868c0-.78.855-1.26 1.52-.852l8.532 5.132a1 1 0 0 1 0 1.704L5.52 13.984C4.855 14.392 4 13.912 4 13.132V2.868Z" />
                            </svg>
                            <span>Pelajari Lebih Lanjut</span>
                        </a>
                    </div>
                </div>

                <!-- Right Column: Transparent Brand Collaboration Artwork Flush to Bottom Edge -->
                <div class="relative flex items-end justify-center lg:col-span-6 lg:justify-end">
                    <img
                        src="{{ asset('images/hero-teamwork.png') }}"
                        alt="Ilustrasi kolaborasi tim mahasiswa TeamMatch menggunakan laptop bersama ikon kompetisi, tim, dan puzzle"
                        width="803"
                        height="585"
                        class="relative z-10 block w-full max-w-lg object-contain sm:max-w-xl lg:max-w-[615px]"
                    />
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Active Competitions Section (#lomba) -->
    <section
        id="lomba"
        x-data="{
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
        }"
        class="bg-white py-20 sm:py-24"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-xl">
                    <h2 class="text-2xl font-extrabold tracking-[-0.02em] text-ink-primary sm:text-3xl">
                        Kompetisi Terbuka
                    </h2>
                    <p class="mt-2.5 text-sm leading-relaxed text-ink-secondary sm:text-base">
                        Pilih kompetisi yang masih membuka pendaftaran dan lihat tim yang sedang mencari anggota.
                    </p>
                </div>

                <!-- Minimal Search Input -->
                <div class="w-full lg:max-w-xs">
                    <label for="landing-competition-search" class="sr-only">Cari lomba aktif</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-ink-secondary">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            id="landing-competition-search"
                            type="search"
                            x-model="query"
                            placeholder="Cari nama lomba atau penyelenggara..."
                            class="w-full rounded-full border border-border-subtle bg-surface-canvas py-2.5 pr-9 pl-10 text-sm text-ink-primary placeholder:text-ink-secondary/80 transition focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-primary/20"
                        />
                        <button
                            type="button"
                            x-show="query.length > 0"
                            x-cloak
                            @click="query = ''"
                            aria-label="Hapus kata kunci pencarian"
                            class="absolute inset-y-0 right-2.5 flex items-center rounded-full p-1 text-ink-secondary transition hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Clean Segmented Filter Bar & Live Count -->
            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-b border-border-subtle pb-4">
                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter jenis kompetisi">
                    <button
                        type="button"
                        @click="selectedType = 'all'"
                        :class="selectedType === 'all'
                            ? 'bg-ink-primary text-white'
                            : 'text-ink-secondary hover:bg-surface-canvas hover:text-ink-primary'"
                        class="cursor-pointer rounded-full px-3.5 py-1.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                    >
                        Semua
                    </button>

                    @foreach ($competitionTypes as $type)
                        <button
                            type="button"
                            @click="selectedType = @js($type)"
                            :class="selectedType === @js($type)
                                ? 'bg-ink-primary text-white'
                                : 'text-ink-secondary hover:bg-surface-canvas hover:text-ink-primary'"
                            class="cursor-pointer rounded-full px-3.5 py-1.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                        >
                            {{ $type }}
                        </button>
                    @endforeach
                </div>

                <p class="text-xs text-ink-secondary tabular-nums">
                    <span class="font-semibold text-ink-primary" x-text="visibleCount">{{ $competitions->count() }}</span>
                    dari {{ $competitions->count() }} kompetisi aktif
                </p>
            </div>

            <!-- Competition Cards Grid -->
            <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3" x-show="visibleCount > 0">
                @foreach ($competitions as $competition)
                    <div x-show="isVisible({{ $competition['id'] }})" class="flex">
                        <x-competition-card :competition="$competition" class="w-full" />
                    </div>
                @endforeach
            </div>

            <!-- Empty Search Result State -->
            <div x-show="visibleCount === 0" x-cloak class="mt-8">
                <x-empty-state
                    title="Lomba tidak ditemukan"
                    description="Tidak ada kompetisi aktif yang cocok dengan pencarianmu. Coba kata kunci lain atau tampilkan semua kompetisi."
                >
                    <x-button variant="outline" size="sm" :pill="true" @click="resetFilters()">
                        Reset Pencarian
                    </x-button>
                </x-empty-state>
            </div>

            <!-- Quiet Footnote -->
            <p class="mt-7 text-xs text-ink-secondary">
                Daftar tim di tiap kompetisi hanya tampil setelah login guna menjaga privasi mahasiswa.
                <a href="{{ route('login') }}" class="font-semibold text-brand-dark underline decoration-brand-primary/40 underline-offset-4 transition hover:text-brand-primary">
                    Masuk untuk melihat tim
                </a>
            </p>
        </div>
    </section>

    <!-- 3. Asymmetric Product Feature Showcase (#fitur) — No Generic 4-Box Icon Grid -->
    <section id="fitur" class="border-y border-border-subtle/80 bg-surface-canvas py-20 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid items-center gap-12 lg:grid-cols-12 lg:gap-16">
                <!-- Left Column: Editorial Feature List -->
                <div class="lg:col-span-5">
                    <h2 class="text-2xl font-extrabold tracking-[-0.02em] text-ink-primary sm:text-3xl">
                        Dibangun untuk membentuk tim yang saling melengkapi
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-ink-secondary sm:text-base">
                        Setiap tahap pembentukan tim dirancang jelas—tanpa menebak kecocokan atau mencari rekan lewat grup chat yang berantakan.
                    </p>

                    <div class="mt-9 divide-y divide-border-subtle border-y border-border-subtle">
                        @foreach ($features as $idx => $feature)
                            <div class="group py-4 first:pt-4 last:pb-4">
                                <div class="flex items-start gap-3.5">
                                    <span class="mt-1 text-xs font-bold text-brand-primary tabular-nums">
                                        0{{ $idx + 1 }}
                                    </span>
                                    <div>
                                        <h3 class="text-[15px] font-bold text-ink-primary">
                                            {{ $feature['title'] }}
                                        </h3>
                                        <p class="mt-1 text-sm leading-relaxed text-ink-secondary">
                                            {{ $feature['description'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Right Column: Authentic Product UI Preview Frame -->
                <div class="lg:col-span-7">
                    <div class="rounded-3xl border border-border-subtle bg-white p-4 shadow-[0_20px_50px_-24px_rgba(15,23,42,0.12)] sm:p-6">
                        <!-- Subtle App Header Bar -->
                        <div class="flex items-center justify-between border-b border-border-subtle pb-4">
                            <div class="flex items-center gap-2.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-brand-primary" aria-hidden="true"></span>
                                <span class="text-xs font-bold tracking-tight text-ink-primary">
                                    Rekomendasi Tim Untukmu
                                </span>
                            </div>
                            <span class="text-xs font-medium text-ink-secondary">
                                5 Parameter · Real-Time
                            </span>
                        </div>

                        <!-- Main Match Card Inside Product Frame -->
                        <div class="mt-5 rounded-2xl border border-border-subtle/90 bg-surface-canvas/70 p-5">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h3 class="text-lg font-extrabold tracking-tight text-ink-primary">
                                        {{ $matchPreview['team_name'] }}
                                    </h3>
                                    <p class="mt-0.5 text-xs text-ink-secondary">
                                        {{ $matchPreview['competition_name'] }} &middot; {{ $matchPreview['members_summary'] }}
                                    </p>
                                </div>

                                <span class="inline-flex shrink-0 items-center rounded-full bg-brand-mint px-3 py-1 text-xs font-extrabold text-brand-dark tabular-nums">
                                    {{ $matchPreview['match_percentage'] }}% Match
                                </span>
                            </div>

                            <!-- Roles Sought -->
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($matchPreview['roles'] as $role)
                                    <span class="rounded-md border border-border-subtle bg-white px-2.5 py-1 text-xs font-semibold text-ink-primary">
                                        {{ $role }}
                                    </span>
                                @endforeach
                            </div>

                            <!-- Crisp Parameter Score Bars -->
                            <div class="mt-5 grid gap-3 sm:grid-cols-3">
                                @foreach ($matchPreview['breakdown'] as $metric)
                                    <div class="rounded-xl border border-border-subtle/80 bg-white p-3">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-ink-secondary">{{ $metric['label'] }}</span>
                                            <span class="font-bold text-ink-primary tabular-nums">{{ $metric['score'] }}%</span>
                                        </div>
                                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                            <div
                                                class="h-full rounded-full bg-brand-primary"
                                                style="width: {{ $metric['score'] }}%"
                                            ></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Match Reasons -->
                            <ul class="mt-4 space-y-2 border-t border-border-subtle/80 pt-4 text-xs text-ink-primary">
                                @foreach ($matchPreview['reasons'] as $reason)
                                    <li class="flex items-start gap-2">
                                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                        </svg>
                                        <span>{{ $reason }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <!-- Supporting Product Signals: Advisor & Team Chat -->
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-xl border border-border-subtle/90 bg-white p-3.5">
                                <p class="text-[11px] font-semibold text-ink-secondary">Dosen Pembimbing</p>
                                <p class="mt-1 text-sm font-bold text-ink-primary">Dr. Hendra Wijaya, M.Kom.</p>
                                <p class="mt-1 inline-flex items-center gap-1.5 text-xs font-medium text-brand-dark">
                                    <span class="h-1.5 w-1.5 rounded-full bg-brand-primary" aria-hidden="true"></span>
                                    Bersedia membimbing · AI &amp; RPL
                                </p>
                            </div>

                            <div class="rounded-xl border border-border-subtle/90 bg-white p-3.5">
                                <p class="text-[11px] font-semibold text-ink-secondary">Ruang Chat Tim</p>
                                <p class="mt-1 text-sm font-bold text-ink-primary">Diskusi Real-Time Terintegrasi</p>
                                <p class="mt-1 text-xs text-ink-secondary">
                                    Anggota &amp; dosen otomatis terhubung saat bergabung
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Open Typographic Workflow & Quiet Platform Numbers (#tentang) -->
    <section id="tentang" class="bg-white py-20 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-6">
                    <h2 class="text-2xl font-extrabold tracking-[-0.02em] text-ink-primary sm:text-3xl">
                        Cara Kerja TeamMatch
                    </h2>
                </div>
                <div class="lg:col-span-6">
                    <p class="text-sm leading-relaxed text-ink-secondary sm:text-base">
                        Alur sederhana sejak mendaftar, menemukan rekan yang cocok, hingga siap mengikuti kompetisi bersama dosen pembimbing.
                    </p>
                </div>
            </div>

            <!-- Open Editorial 4-Step Row (No Heavy Boxed Cards) -->
            <ol class="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-4 lg:gap-10">
                @foreach ($steps as $step)
                    <li class="border-t-2 border-border-subtle pt-5 transition-colors hover:border-brand-primary">
                        <span class="text-xs font-extrabold tracking-widest text-brand-primary tabular-nums">
                            {{ $step['number'] }}
                        </span>
                        <h3 class="mt-3 text-base font-bold text-ink-primary">
                            {{ $step['title'] }}
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-secondary">
                            {{ $step['description'] }}
                        </p>
                    </li>
                @endforeach
            </ol>

            <!-- Quiet Editorial Metrics Row -->
            <dl class="mt-16 grid grid-cols-2 gap-8 border-t border-border-subtle pt-10 sm:grid-cols-4">
                <div>
                    <dt class="text-xs font-medium text-ink-secondary">Kompetisi aktif</dt>
                    <dd class="mt-1.5 text-3xl font-extrabold tracking-tight text-ink-primary tabular-nums">
                        {{ $stats['open_competitions_count'] }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-secondary">Tim terbentuk</dt>
                    <dd class="mt-1.5 text-3xl font-extrabold tracking-tight text-ink-primary tabular-nums">
                        {{ $stats['teams_count'] }}+
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-secondary">Mahasiswa terdaftar</dt>
                    <dd class="mt-1.5 text-3xl font-extrabold tracking-tight text-ink-primary tabular-nums">
                        {{ $stats['students_count'] }}+
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-secondary">Dosen pembimbing</dt>
                    <dd class="mt-1.5 text-3xl font-extrabold tracking-tight text-ink-primary tabular-nums">
                        {{ $stats['lecturers_count'] }}
                    </dd>
                </div>
            </dl>
        </div>
    </section>

    <!-- 5. Crisp Architectural Closing CTA -->
    <section class="bg-white pb-20 sm:pb-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-8 rounded-3xl bg-brand-dark px-7 py-10 text-white sm:px-12 sm:py-12 lg:flex-row lg:items-center">
                <div class="max-w-xl">
                    <h2 class="text-2xl font-extrabold tracking-[-0.02em] sm:text-3xl">
                        Siap menemukan tim terbaik untuk kompetisi berikutnya?
                    </h2>
                    <p class="mt-2.5 text-sm leading-relaxed text-emerald-100/80 sm:text-base">
                        Buat profil mahasiswamu dalam beberapa menit dan mulai kolaborasi yang lebih terarah.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @auth
                        <x-button
                            :href="Route::has('dashboard') ? route('dashboard') : route('landing')"
                            variant="primary"
                            size="lg"
                            :pill="true"
                            class="px-7 py-3.5 text-[15px] font-bold"
                        >
                            <span>Buka Dashboard</span>
                            <span aria-hidden="true">&rarr;</span>
                        </x-button>
                    @else
                        <x-button
                            :href="route('register')"
                            variant="primary"
                            size="lg"
                            :pill="true"
                            class="px-7 py-3.5 text-[15px] font-bold"
                        >
                            <span>Daftar Gratis</span>
                            <span aria-hidden="true">&rarr;</span>
                        </x-button>
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center justify-center rounded-full border border-white/25 px-6 py-3.5 text-[15px] font-semibold text-white transition hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light focus-visible:ring-offset-2 focus-visible:ring-offset-brand-dark"
                        >
                            Masuk
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </section>
@endsection
