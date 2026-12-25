@extends('layouts.app')

@section('title', $team->name.' — Tim Bimbingan — TeamMatch')
@section('breadcrumb', 'Tim Bimbingan / '.$team->name)

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Enums\TeamStatus;
        use App\Support\DateTimeHelper;
        use Illuminate\Support\Facades\Route;

        $competition = $team->competition;
        $isCompetitionClosed = $competition->status === CompetitionStatus::CLOSED;
        $isCompleted = $team->status === TeamStatus::COMPLETED;
        $canResign = ! $isCompleted;
        $hasChatRoute = $team->conversation && Route::has('chat.show');
        $activeCount = $team->activeMembers->count();
    @endphp

    <div
        x-data="{ resignModalOpen: {{ $errors->has('reason') ? 'true' : 'false' }} }"
        class="space-y-6"
    >
        <!-- Back Link -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a
                href="{{ route('lecturer.teams.index', ['tab' => $isCompleted ? 'completed' : 'active']) }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-secondary transition hover:text-brand-dark"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke Tim Bimbingan</span>
            </a>

            {{-- <x-badge variant="info">Mode Tinjau Pembimbing (Read-Only)</x-badge> --}}
        </div>

        <!-- Header Card -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge :variant="$team->status === TeamStatus::OPEN ? 'success' : ($team->status === TeamStatus::FULL ? 'warning' : 'neutral')">
                            Tim {{ $team->status->value }}
                        </x-badge>
                        <x-badge :variant="$isCompetitionClosed ? 'neutral' : 'success'">
                            Lomba {{ $competition->status->value }}
                        </x-badge>
                        @if ($competition->is_verified)
                            <x-badge variant="success">&#10003; Terverifikasi</x-badge>
                        @endif
                    </div>

                    <h1 class="mt-3 text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        {{ $team->name }}
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Kompetisi:
                        <a href="{{ route('competitions.show', $competition) }}" class="font-semibold text-brand-dark hover:underline">
                            {{ $competition->name }}
                        </a>
                        &middot; {{ $competition->organizer }}
                    </p>
                    <p class="mt-1 text-xs tabular-nums text-ink-secondary">
                        Batas akhir pendaftaran: {{ DateTimeHelper::formatDateTimeWib($competition->registration_end) }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($hasChatRoute)
                        <a
                            href="{{ route('chat.show', $team->conversation) }}"
                            class="inline-flex items-center rounded-xl bg-brand-primary px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-secondary"
                        >
                            Buka Chat Tim
                        </a>
                    @else
                        <span class="inline-flex items-center rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2 text-xs font-semibold text-ink-secondary">
                            Chat Tim (Tersedia di Fase 9)
                        </span>
                    @endif

                    @if ($canResign)
                        <x-button
                            type="button"
                            variant="danger"
                            size="sm"
                            @click="resignModalOpen = true"
                        >
                            Mundur dari Pembimbingan
                        </x-button>
                    @endif
                </div>
            </div>

            <div class="mt-5 rounded-xl border border-border-subtle bg-surface-canvas/70 p-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-ink-secondary">Deskripsi &amp; Ide Tim</h2>
                <p class="mt-1.5 text-sm leading-relaxed text-ink-primary">{{ $team->description }}</p>
            </div>
        </section>

        <!-- Grid: Anggota Tim + Posisi/Minat/Jadwal -->
        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Daftar Anggota Aktif (Read-Only, Tanpa PII NIM/Email — SR-03, BR-20) -->
            <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs lg:col-span-7">
                <div class="flex items-center justify-between border-b border-border-subtle pb-4">
                    <div>
                        <h2 class="text-base font-bold text-ink-primary">Anggota Tim</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">
                            Pengelolaan keanggotaan dan rekrutmen dilakukan oleh Ketua Tim.
                        </p>
                    </div>
                    <x-badge variant="success" class="tabular-nums">{{ $activeCount }} / {{ $team->max_members }} Anggota</x-badge>
                </div>

                <div class="mt-4 space-y-3">
                    @foreach ($team->activeMembers as $member)
                        @php
                            $mUser = $member->user;
                            $mProfile = $mUser?->studentProfile;
                            $isTeamLeader = (int) $team->leader_id === (int) $member->user_id;
                            $mAvatar = ($mProfile?->photo && Route::has('avatars.show'))
                                ? route('avatars.show', $mUser)
                                : null;
                            $mInitials = collect(explode(' ', trim((string) ($mUser?->name ?? 'M'))))
                                ->filter()
                                ->take(2)
                                ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
                                ->implode('');
                        @endphp
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-border-subtle bg-surface-canvas/60 p-3.5">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-brand-light bg-brand-mint text-xs font-bold text-brand-dark">
                                    @if ($mAvatar)
                                        <img src="{{ $mAvatar }}" alt="{{ $mUser?->name }}" class="h-full w-full object-cover">
                                    @else
                                        <span>{{ $mInitials }}</span>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <p class="truncate text-sm font-bold text-ink-primary">{{ $mUser?->name }}</p>
                                        @if ($isTeamLeader)
                                            <x-badge variant="info">Ketua Tim</x-badge>
                                        @endif
                                    </div>
                                    <p class="text-xs text-ink-secondary">
                                        {{ $mProfile?->prodi ?? 'Prodi tidak dicantumkan' }}
                                        @if ($mProfile?->semester)
                                            &middot; Semester {{ $mProfile->semester }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <span class="shrink-0 rounded-lg bg-brand-mint/70 px-2.5 py-1 text-xs font-semibold text-brand-dark">
                                {{ $member->requirement?->role_name ?? $member->role_name }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- Info Posisi, Minat & Jadwal -->
            <div class="space-y-6 lg:col-span-5">
                <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-ink-primary">Posisi &amp; Kebutuhan Tim</h2>
                    @if ($team->requirements->isEmpty())
                        <p class="mt-3 text-xs text-ink-secondary">Tim ini tidak menentukan posisi spesifik.</p>
                    @else
                        <div class="mt-3 space-y-2.5">
                            @foreach ($team->requirements as $req)
                                <div class="rounded-xl border border-border-subtle bg-surface-canvas/70 p-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-ink-primary">{{ $req->role_name }}</p>
                                        <span class="text-[11px] font-semibold tabular-nums text-ink-secondary">
                                            Terisi {{ (int) ($req->active_members_count ?? 0) }} / {{ $req->quota }}
                                        </span>
                                    </div>
                                    @if ($req->skills->isNotEmpty())
                                        <div class="mt-2 flex flex-wrap gap-1">
                                            @foreach ($req->skills as $skill)
                                                <span class="rounded border border-border-subtle bg-white px-2 py-0.5 text-[11px] text-ink-secondary">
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

                <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs space-y-4">
                    <div>
                        <h2 class="text-sm font-bold text-ink-primary">Minat &amp; Topik Tim</h2>
                        @if ($team->interests->isEmpty())
                            <p class="mt-1.5 text-xs text-ink-secondary">Belum ada minat yang dipilih.</p>
                        @else
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($team->interests as $interest)
                                    <span class="rounded-full bg-brand-mint px-2.5 py-0.5 text-xs font-semibold text-brand-dark">
                                        {{ $interest->name }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="border-t border-border-subtle pt-4">
                        <h2 class="text-sm font-bold text-ink-primary">Jadwal Diskusi Tim</h2>
                        @if ($team->availabilities->isEmpty())
                            <p class="mt-1.5 text-xs text-ink-secondary">Belum ada jadwal ketersediaan tim.</p>
                        @else
                            <ul class="mt-2 space-y-1.5 text-xs text-ink-primary">
                                @foreach ($team->availabilities as $slot)
                                    <li class="flex items-center justify-between rounded-lg bg-surface-canvas px-3 py-1.5">
                                        <span class="font-semibold">{{ $slot->day->label() }}</span>
                                        <span class="tabular-nums text-ink-secondary">
                                            {{ substr((string) $slot->start_time, 0, 5) }} – {{ substr((string) $slot->end_time, 0, 5) }} WIB
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            </div>
        </div>

        <!-- Modal Mundur dari Pembimbingan (BR-21: wajib alasan saat lomba CLOSED) -->
        @if ($canResign)
            <div
                x-show="resignModalOpen"
                x-cloak
                @keydown.escape.window="resignModalOpen = false"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                aria-label="Mundur dari Pembimbingan"
            >
                <div
                    x-show="resignModalOpen"
                    x-transition.opacity
                    @click="resignModalOpen = false"
                    class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"
                ></div>

                <div
                    x-show="resignModalOpen"
                    x-transition
                    class="relative z-10 w-full max-w-md rounded-2xl border border-border-subtle bg-white p-6 shadow-xl"
                >
                    <h3 class="text-base font-bold text-ink-primary">Mundur dari Pembimbingan {{ $team->name }}?</h3>
                    <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                        Status Anda sebagai Dosen Pembimbing tim ini akan dilepas, Anda akan dikeluarkan dari ruang chat tim, dan seluruh anggota aktif akan menerima notifikasi.
                    </p>

                    @if ($isCompetitionClosed)
                        <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                            <strong>Kompetisi sudah ditutup (CLOSED):</strong> Anda wajib mencantumkan alasan mundur darurat.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('lecturer.teams.resign', $team) }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="resign_reason" class="block text-xs font-semibold text-ink-primary">
                                Alasan Mundur
                                @if ($isCompetitionClosed)
                                    <span class="text-red-600">* (Wajib)</span>
                                @else
                                    <span class="text-ink-secondary">(Opsional)</span>
                                @endif
                            </label>
                            <textarea
                                id="resign_reason"
                                name="reason"
                                rows="3"
                                maxlength="500"
                                @if ($isCompetitionClosed) required @endif
                                placeholder="Tuliskan alasan singkat pengunduran diri dari pembimbingan..."
                                class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                            >{{ old('reason') }}</textarea>
                            @error('reason')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end gap-2">
                            <x-button type="button" variant="secondary" size="sm" @click="resignModalOpen = false">Batal</x-button>
                            <x-button type="submit" variant="danger" size="sm">Ya, Mundur dari Tim</x-button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
