@extends('layouts.app')

@section('title', $team->name . ' — Detail Tim Publik — TeamMatch')
@section('breadcrumb', 'Kompetisi / ' . $team->competition->name . ' / ' . $team->name)

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Enums\TeamStatus;
        use App\Support\DateTimeHelper;
        use Illuminate\Support\Facades\Route;

        $competitionOpen = $team->competition->status === CompetitionStatus::OPEN;
        $deadlineWib = DateTimeHelper::formatDateTimeWib($team->competition->registration_end);
        $isUrgent = $competitionOpen && DateTimeHelper::isDeadlineUrgent($team->competition->registration_end);

        $statusMeta = match ($team->status) {
            TeamStatus::OPEN => ['label' => 'Terbuka (OPEN)', 'variant' => 'success'],
            TeamStatus::FULL => ['label' => 'Kuota Penuh (FULL)', 'variant' => 'warning'],
            TeamStatus::CLOSED => ['label' => 'Tertutup (CLOSED)', 'variant' => 'neutral'],
            TeamStatus::COMPLETED => ['label' => 'Selesai (COMPLETED)', 'variant' => 'neutral'],
        };

        $capacityPercent =
            $team->max_members > 0 ? min(100, (int) round(($activeMembersCount / $team->max_members) * 100)) : 0;

        $uniqueSkills = $team->requirements->flatMap(static fn($req) => $req->skills)->unique('id')->values();

        $canSubmitJoinRequest = Route::has('join-requests.store');
    @endphp

    <div class="space-y-6">
        <!-- Back Navigation -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('competitions.show', $team->competition) }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-secondary transition hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary rounded-md">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke {{ $team->competition->name }}</span>
            </a>

            {{-- <span class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-secondary">
                <svg class="h-4 w-4 text-brand-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                </svg>
                <span>Tampilan Publik &middot; Privasi Anggota Terjaga</span>
            </span> --}}
        </div>

        <!-- Hero Header Card -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge :variant="$statusMeta['variant']">{{ $statusMeta['label'] }}</x-badge>
                        <x-badge :variant="$competitionOpen ? 'success' : 'neutral'">
                            Lomba {{ $team->competition->status->value }}
                        </x-badge>
                        @if ($team->competition->is_verified)
                            <x-badge variant="success">&#10003; Lomba Terverifikasi</x-badge>
                        @endif
                    </div>

                    <h1 class="mt-3 text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        {{ $team->name }}
                    </h1>

                    <p class="mt-1 text-sm text-ink-secondary">
                        Kompetisi:
                        <a href="{{ route('competitions.show', $team->competition) }}"
                            class="font-semibold text-brand-dark underline-offset-2 hover:underline">
                            {{ $team->competition->name }}
                        </a>
                        &middot; {{ $team->competition->organizer }}
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2.5 text-xs">
                        <div
                            class="inline-flex items-center gap-1.5 rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 font-semibold tabular-nums text-ink-primary">
                            <svg class="h-4 w-4 text-brand-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>
                            <span>{{ $activeMembersCount }}/{{ $team->max_members }} Anggota</span>
                            <span class="text-ink-secondary">&middot;</span>
                            <span class="{{ $remainingTotalSlots > 0 ? 'text-brand-dark' : 'text-amber-700' }}">
                                {{ $remainingTotalSlots > 0 ? "Tersisa {$remainingTotalSlots} Slot" : 'Penuh' }}
                            </span>
                        </div>

                        <div
                            class="inline-flex items-center gap-1.5 rounded-xl border {{ $isUrgent ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-border-subtle bg-surface-canvas text-ink-primary' }} px-3 py-2 font-medium tabular-nums">
                            <svg class="h-4 w-4 {{ $isUrgent ? 'text-amber-600' : 'text-ink-secondary' }}"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            <span>Batas Daftar: {{ $deadlineWib }}</span>
                        </div>

                        @if ($team->advisor)
                            <div
                                class="inline-flex items-center gap-1.5 rounded-xl border border-brand-light bg-brand-mint/50 px-3 py-2 font-semibold text-brand-dark">
                                <svg class="h-4 w-4 text-brand-primary" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" />
                                </svg>
                                <span>Dibimbing {{ $team->advisor->name }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Join Action Panel (Left-Accent Slim Bar) -->
                <div class="w-full shrink-0 border-t border-border-subtle pt-4 lg:w-72 lg:border-t-0 lg:pt-0">
                    @if (!auth()->user()?->isStudent())
                        <div class="border-l-2 border-slate-300 py-0.5 pl-3.5">
                            <div class="flex items-center gap-1.5">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-slate-400" aria-hidden="true"></span>
                                <p class="text-xs font-bold text-ink-primary">Mode Tinjauan Publik</p>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                Hanya akun Mahasiswa yang dapat mengirim permintaan gabung ke tim.
                            </p>
                        </div>
                    @elseif (!$competitionOpen)
                        <div class="border-l-2 border-slate-300 py-0.5 pl-3.5">
                            <div class="flex items-center gap-1.5">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-slate-400" aria-hidden="true"></span>
                                <p class="text-xs font-bold text-ink-primary">Pendaftaran Kompetisi Ditutup</p>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                Kompetisi ini sudah berstatus arsip (CLOSED) sehingga rekrutmen tim tidak lagi tersedia.
                            </p>
                        </div>
                    @elseif ($alreadyActiveInSameCompetition)
                        <div class="border-l-2 border-blue-500 py-0.5 pl-3.5">
                            <div class="flex items-center gap-1.5">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-blue-500" aria-hidden="true"></span>
                                <p class="text-xs font-bold text-ink-primary">Sudah Tergabung di Lomba Ini</p>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                Kamu sudah tercatat aktif di tim lain pada kompetisi yang sama (maks. 1 tim aktif per
                                lomba).
                            </p>
                            <a href="{{ route('teams.my') }}"
                                class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-brand-dark hover:underline">
                                <span>Lihat Tim Saya</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    @elseif ($hasPendingJoinRequest)
                        <div class="border-l-2 border-amber-500 py-0.5 pl-3.5">
                            <div class="flex items-center gap-1.5">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span>
                                <p class="text-xs font-bold text-ink-primary">Lamaran Menunggu Tinjauan</p>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                Permintaan gabung kamu ke tim ini sedang menunggu persetujuan Ketua Tim.
                            </p>
                            <a href="{{ route('recruitment.index') }}"
                                class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-brand-dark hover:underline">
                                <span>Pantau di Rekrutmen</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    @elseif ($team->status !== TeamStatus::OPEN || $remainingTotalSlots === 0)
                        <div class="border-l-2 border-slate-300 py-0.5 pl-3.5">
                            <div class="flex items-center gap-1.5">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-slate-400" aria-hidden="true"></span>
                                <p class="text-xs font-bold text-ink-primary">Rekrutmen Sedang Ditutup</p>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                Tim ini saat ini berstatus <strong>{{ $team->status->value }}</strong> dan tidak menerima
                                permintaan gabung baru.
                            </p>
                        </div>
                    @elseif (!$profileCompleted)
                        <div class="border-l-2 border-amber-500 py-0.5 pl-3.5">
                            <div class="flex items-center gap-1.5">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span>
                                <p class="text-xs font-bold text-ink-primary">Profil Belum
                                    {{ config('teammatch.profile_completion_min', 70) }}%</p>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                Lengkapi profilmu hingga minimal {{ config('teammatch.profile_completion_min', 70) }}%
                                terlebih dahulu untuk melamar tim.
                            </p>
                            <a href="{{ route('student.profile.edit') }}"
                                class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-brand-dark hover:underline">
                                <span>Lengkapi Profil Sekarang</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    @elseif ($isJoinable)
                        <div class="border-l-2 border-brand-primary py-0.5 pl-3.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold text-ink-primary">Tertarik Bergabung?</span>
                                <span class="font-semibold tabular-nums text-brand-dark">{{ $remainingTotalSlots }} slot
                                    kosong</span>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                Pilih posisi yang sesuai dengan keahlianmu dan kirim permintaan gabung ke Ketua Tim.
                            </p>
                            <div class="mt-3">
                                <x-button type="button" variant="primary" size="md" class="w-full"
                                    @click="$dispatch('open-modal', 'join-team-modal')">
                                    Gabung Tim Ini
                                </x-button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <!-- Main 2-Column Content Grid -->
        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Left Primary Column -->
            <div class="space-y-6 lg:col-span-8">
                <!-- Deskripsi & Minat -->
                <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-ink-primary">Tentang Tim & Ide Kompetisi</h2>
                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-ink-primary">
                        {{ $team->description }}
                    </p>

                    @if ($team->interests->isNotEmpty() || $uniqueSkills->isNotEmpty())
                        <div class="mt-5 grid gap-4 border-t border-border-subtle pt-5 sm:grid-cols-2">
                            @if ($team->interests->isNotEmpty())
                                <div>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-ink-secondary">Bidang Minat
                                        Tim</h3>
                                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                                        @foreach ($team->interests as $interest)
                                            <span
                                                class="rounded-lg bg-brand-mint/70 px-2.5 py-1 text-xs font-semibold text-brand-dark">
                                                {{ $interest->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($uniqueSkills->isNotEmpty())
                                <div>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-ink-secondary">Keahlian
                                        Utama Dicari</h3>
                                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                                        @foreach ($uniqueSkills as $skill)
                                            <span
                                                class="rounded-lg border border-border-subtle bg-surface-canvas px-2.5 py-1 text-xs font-medium text-ink-primary">
                                                {{ $skill->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </section>

                <!-- Posisi Kebutuhan & Sisa Slot -->
                <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-ink-primary">Posisi yang Dibutuhkan</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Rincian kuota dan keahlian yang dicari tim ini untuk melengkapi komposisi lomba.
                            </p>
                        </div>
                        <x-badge :variant="$openRequirements->isNotEmpty() || $canApplyGeneral ? 'success' : 'neutral'">
                            {{ $openRequirements->count() }} Posisi Terbuka
                        </x-badge>
                    </div>

                    @if ($requirementsWithSlots->isEmpty())
                        <div
                            class="mt-4 rounded-xl border border-dashed border-border-subtle bg-surface-canvas p-5 text-center">
                            <p class="text-sm font-semibold text-ink-primary">Terbuka untuk Anggota Umum</p>
                            <p class="mt-1 text-xs text-ink-secondary">
                                Ketua Tim belum menetapkan posisi spesifik. Kamu dapat melamar sebagai <strong>Anggota
                                    Umum</strong> selama masih ada sisa slot tim.
                            </p>
                        </div>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach ($requirementsWithSlots as $reqItem)
                                @php
                                    $req = $reqItem['model'];
                                    $filled = $reqItem['filled'];
                                    $remaining = $reqItem['remaining'];
                                    $reqPercent =
                                        $req->quota > 0 ? min(100, (int) round(($filled / $req->quota) * 100)) : 0;
                                @endphp
                                <div
                                    class="rounded-xl border border-border-subtle bg-surface-canvas/70 p-4 transition hover:border-brand-primary/35">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <h3 class="text-sm font-bold text-ink-primary">{{ $req->role_name }}</h3>
                                            @if ($req->description)
                                                <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                                    {{ $req->description }}</p>
                                            @endif
                                        </div>

                                        @if ($remaining > 0)
                                            <x-badge variant="success" class="tabular-nums">
                                                Tersisa {{ $remaining }} / {{ $req->quota }} Slot
                                            </x-badge>
                                        @else
                                            <x-badge variant="neutral" class="tabular-nums">
                                                Terpenuhi ({{ $filled }}/{{ $req->quota }})
                                            </x-badge>
                                        @endif
                                    </div>

                                    <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full {{ $remaining > 0 ? 'bg-brand-primary' : 'bg-slate-400' }}"
                                            style="width: {{ $reqPercent }}%"></div>
                                    </div>

                                    @if ($req->skills->isNotEmpty())
                                        <div class="mt-3 flex flex-wrap gap-1.5">
                                            @foreach ($req->skills as $skill)
                                                <span
                                                    class="rounded-md border border-border-subtle bg-white px-2 py-0.5 text-[11px] font-medium text-ink-secondary">
                                                    {{ $skill->name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                <!-- Daftar Anggota Aktif (Bebas PII SR-03) -->
                <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-ink-primary">Anggota Tim Saat Ini</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Menampilkan informasi publik anggota (nama, peran, dan program studi).
                            </p>
                        </div>
                        <span class="text-xs font-semibold tabular-nums text-ink-secondary">
                            {{ $activeMembersCount }} Orang Aktif
                        </span>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($team->activeMembers as $member)
                            @php
                                $memberUser = $member->user;
                                $isMemberLeader = $memberUser && $memberUser->id === $team->leader_id;
                                $memberProfile = $memberUser?->studentProfile;
                                $memberAvatarUrl =
                                    $memberProfile?->photo && Route::has('avatars.show')
                                        ? route('avatars.show', $memberUser)
                                        : null;
                                $memberInitials = collect(explode(' ', trim((string) ($memberUser?->name ?? 'M'))))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn(string $part): string => strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                            @endphp
                            <div
                                class="flex items-center gap-3 rounded-xl border border-border-subtle bg-surface-canvas/60 p-3.5">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-brand-light/70 bg-brand-mint text-xs font-bold text-brand-dark">
                                    @if ($memberAvatarUrl)
                                        <img src="{{ $memberAvatarUrl }}" alt="Avatar {{ $memberUser->name }}"
                                            class="h-full w-full object-cover">
                                    @else
                                        <span>{{ $memberInitials }}</span>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <p class="truncate text-sm font-bold text-ink-primary">{{ $memberUser?->name }}
                                        </p>
                                        @if ($isMemberLeader)
                                            <x-badge variant="info">Ketua Tim</x-badge>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 truncate text-xs font-medium text-brand-dark">
                                        {{ $member->requirement?->role_name ?? $member->role_name }}
                                    </p>
                                    @if ($memberProfile?->prodi)
                                        <p class="mt-0.5 truncate text-[11px] text-ink-secondary">
                                            {{ $memberProfile->prodi }}
                                            @if ($memberProfile->semester)
                                                &middot; Semester {{ $memberProfile->semester }}
                                            @endif
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            <!-- Right Secondary Column -->
            <div class="space-y-6 lg:col-span-4">
                <!-- Ringkasan Kapasitas -->
                <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                    <h2 class="text-sm font-bold text-ink-primary">Ringkasan Kapasitas Tim</h2>
                    <div class="mt-3">
                        <div class="flex items-center justify-between text-xs font-semibold">
                            <span class="text-ink-secondary">Terisi</span>
                            <span class="tabular-nums text-ink-primary">{{ $activeMembersCount }} /
                                {{ $team->max_members }} Anggota</span>
                        </div>
                        <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-100 ring-1 ring-border-subtle">
                            <div class="h-full rounded-full transition-all duration-300 {{ $remainingTotalSlots > 0 ? 'bg-brand-primary' : 'bg-amber-500' }}"
                                style="width: {{ $capacityPercent }}%"></div>
                        </div>
                    </div>

                    <dl class="mt-4 space-y-2.5 border-t border-border-subtle pt-4 text-xs">
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-secondary">Target Minimal</dt>
                            <dd class="font-semibold tabular-nums text-ink-primary">{{ $team->min_members }} Orang</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-secondary">Batas Maksimal</dt>
                            <dd class="font-semibold tabular-nums text-ink-primary">{{ $team->max_members }} Orang</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-secondary">Sisa Slot Tersedia</dt>
                            <dd
                                class="font-semibold tabular-nums {{ $remainingTotalSlots > 0 ? 'text-brand-dark' : 'text-amber-700' }}">
                                {{ $remainingTotalSlots }} Slot
                            </dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-secondary">Ketua Tim</dt>
                            <dd class="font-semibold text-ink-primary">{{ $team->leader?->name }}</dd>
                        </div>
                    </dl>
                </section>

                <!-- Jadwal Diskusi Tim -->
                <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                    <h2 class="text-sm font-bold text-ink-primary">Jadwal Diskusi Tim (WIB)</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">
                        Waktu rutin yang disepakati tim untuk koordinasi dan pengerjaan lomba.
                    </p>

                    @if ($team->availabilities->isEmpty())
                        <p
                            class="mt-3 rounded-xl border border-dashed border-border-subtle bg-surface-canvas px-3.5 py-3 text-xs text-ink-secondary">
                            Jadwal diskusi fleksibel / belum ditentukan secara spesifik.
                        </p>
                    @else
                        <ul class="mt-3 space-y-2">
                            @foreach ($team->availabilities as $slot)
                                <li
                                    class="flex items-center justify-between rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2 text-xs">
                                    <span class="font-semibold text-ink-primary">{{ $slot->day->label() }}</span>
                                    <span class="font-medium tabular-nums text-brand-dark">
                                        {{ substr((string) $slot->start_time, 0, 5) }} –
                                        {{ substr((string) $slot->end_time, 0, 5) }} WIB
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <!-- Dosen Pembimbing -->
                <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                    <h2 class="text-sm font-bold text-ink-primary">Dosen Pembimbing</h2>
                    @if ($team->advisor)
                        <div class="mt-3 rounded-xl border border-brand-light bg-brand-mint/40 p-3.5">
                            <p class="text-sm font-bold text-brand-dark">{{ $team->advisor->name }}</p>
                            @if ($team->advisor->lecturerProfile?->prodi)
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Prodi {{ $team->advisor->lecturerProfile->prodi }}
                                </p>
                            @endif
                            @if ($team->advisor->lecturerProfile?->expertise)
                                <p class="mt-2 text-xs leading-relaxed text-ink-primary">
                                    <span class="font-semibold text-ink-secondary">Bidang Keahlian:</span>
                                    {{ $team->advisor->lecturerProfile->expertise }}
                                </p>
                            @endif
                        </div>
                    @else
                        <p
                            class="mt-3 rounded-xl border border-dashed border-border-subtle bg-surface-canvas px-3.5 py-3 text-xs text-ink-secondary">
                            Tim ini belum memiliki Dosen Pembimbing aktif.
                        </p>
                    @endif
                </section>
            </div>
        </div>
    </div>

    <!-- Modal Gabung Tim -->
    @if ($isJoinable)
        <div x-data="{ open: {{ $errors->hasAny(['team_requirement_id', 'message']) ? 'true' : 'false' }} }" x-on:open-modal.window="if ($event.detail === 'join-team-modal') open = true"
            x-on:close-modal.window="if ($event.detail === 'join-team-modal') open = false"
            x-on:keydown.escape.window="open = false" x-show="open" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
            aria-labelledby="modal-join-team-title">
            <div x-show="open" x-transition.opacity class="fixed inset-0 bg-ink-primary/40 backdrop-blur-xs"
                @click="open = false"></div>

            <div x-show="open" x-transition.scale.95
                class="relative z-10 w-full max-w-lg rounded-2xl border border-border-subtle bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="modal-join-team-title" class="text-base font-bold text-ink-primary">
                            Ajukan Gabung ke {{ $team->name }}
                        </h3>
                        <p class="mt-1 text-xs text-ink-secondary">
                            Pilih posisi target yang sesuai dan tuliskan perkenalan singkat untuk Ketua Tim.
                        </p>
                    </div>
                    <button type="button" @click="open = false"
                        class="rounded-lg p-1 text-ink-secondary transition hover:bg-surface-canvas hover:text-ink-primary"
                        aria-label="Tutup modal">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @if ($canSubmitJoinRequest)
                    <form method="POST" action="{{ route('join-requests.store', $team) }}" class="mt-4 space-y-4">
                        @csrf
                        @php
                            $joinRequirementOptions = collect($openRequirements)
                                ->map(
                                    static fn(array $reqItem): array => [
                                        'value' => (string) $reqItem['model']->id,
                                        'label' => (string) $reqItem['model']->role_name,
                                        'badge' => 'Tersisa ' . $reqItem['remaining'] . ' slot',
                                        'badgeVariant' => 'success',
                                    ],
                                )
                                ->values()
                                ->all();

                            if ($canApplyGeneral) {
                                $joinRequirementOptions[] = [
                                    'value' => '',
                                    'label' => 'Anggota Umum (Tanpa Posisi Spesifik)',
                                ];
                            }

                            $initialJoinRequirementId = (string) ($joinRequirementOptions[0]['value'] ?? '');
                        @endphp

                        <div>
                            <label for="join-requirement-id" class="block text-xs font-semibold text-ink-primary">
                                Posisi Target <span class="text-red-600">*</span>
                            </label>
                            <x-select id="join-requirement-id" name="team_requirement_id" :options="$joinRequirementOptions"
                                :value="(string) old('team_requirement_id', $initialJoinRequirementId)" placeholder="Pilih posisi target" :required="!$canApplyGeneral" surface="canvas"
                                class="mt-1.5" />
                            @error('team_requirement_id')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="join-message" class="block text-xs font-semibold text-ink-primary">
                                Pesan Perkenalan (Opsional)
                            </label>
                            <textarea id="join-message" name="message" rows="3" maxlength="500"
                                placeholder="Ceritakan pengalaman singkat atau kontribusi yang siap kamu berikan..."
                                class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint">{{ old('message') }}</textarea>
                            @error('message')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-2">
                            <x-button type="button" variant="secondary" size="sm"
                                @click="open = false">Batal</x-button>
                            <x-button type="submit" variant="primary" size="sm">Kirim Permintaan Gabung</x-button>
                        </div>
                    </form>
                @else
                    <div
                        class="mt-4 rounded-xl border border-brand-light bg-brand-mint/40 p-4 text-xs leading-relaxed text-brand-dark">
                        <p class="font-semibold">Alur Pengiriman Lamaran (Join Request)</p>
                        <p class="mt-1">
                            Pengajuan bergabung saat ini tidak tersedia untuk tim ini.
                        </p>
                    </div>
                    <div class="mt-5 flex justify-end">
                        <x-button type="button" variant="secondary" size="sm"
                            @click="open = false">Tutup</x-button>
                    </div>
                @endif
            </div>
        </div>
    @endif
@endsection
