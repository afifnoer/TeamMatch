@extends('layouts.app')

@section('title', 'Rekrutmen — TeamMatch')
@section('breadcrumb', 'Rekrutmen')

@section('content')
    @php
        use App\Enums\RequestStatus;
        use App\Support\DateTimeHelper;

        $statusBadge = static fn (RequestStatus $status): array => match ($status) {
            RequestStatus::PENDING => ['label' => 'Menunggu', 'variant' => 'warning'],
            RequestStatus::ACCEPTED => ['label' => 'Diterima', 'variant' => 'success'],
            RequestStatus::REJECTED => ['label' => 'Ditolak', 'variant' => 'error'],
            RequestStatus::EXPIRED => ['label' => 'Kedaluwarsa', 'variant' => 'neutral'],
            RequestStatus::CANCELLED => ['label' => 'Dibatalkan', 'variant' => 'neutral'],
        };
    @endphp

    <div class="space-y-6">
        <!-- Header Card -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="success">Pusat Rekrutmen</x-badge>
                        <span class="text-xs font-medium text-ink-secondary tabular-nums">
                            {{ $pendingInvitationsCount }} Undangan Masuk &middot; {{ $pendingApplicationsCount }} Lamaran Menunggu
                        </span>
                    </div>
                    <h1 class="mt-2 text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">
                        Rekrutmen Anggota
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Tinjau undangan bergabung dari Ketua Tim dan pantau status seluruh permintaan gabung yang telah kamu kirim.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <x-button :href="route('competitions.index')" variant="outline" size="md">
                        Jelajahi Lomba & Tim
                    </x-button>
                    <x-button :href="route('teams.my')" variant="secondary" size="md">
                        Lihat Tim Saya
                    </x-button>
                </div>
            </div>

            <!-- Summary Strip -->
            <div class="mt-5 grid gap-3 border-t border-border-subtle pt-5 sm:grid-cols-3">
                <div class="flex items-center gap-3 rounded-xl border border-border-subtle bg-surface-canvas px-4 py-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-mint text-brand-primary">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-ink-secondary">Undangan Menunggu</p>
                        <p class="text-lg font-bold tabular-nums text-ink-primary">{{ $pendingInvitationsCount }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-xl border border-border-subtle bg-surface-canvas px-4 py-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-ink-secondary">Lamaran Menunggu</p>
                        <p class="text-lg font-bold tabular-nums text-ink-primary">{{ $pendingApplicationsCount }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-xl border border-border-subtle bg-surface-canvas px-4 py-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-ink-secondary">Total Riwayat</p>
                        <p class="text-lg font-bold tabular-nums text-ink-primary">{{ $invitations->count() + $joinRequests->count() }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Segmented Tabs -->
        <nav class="inline-flex max-w-full overflow-x-auto rounded-xl border border-border-subtle bg-white p-1 shadow-xs" aria-label="Tab Rekrutmen">
            <a
                href="{{ route('recruitment.index', ['tab' => 'invitations']) }}"
                class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3.5 py-2 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary sm:px-4 sm:text-sm {{ $tab === 'invitations' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:bg-surface-canvas hover:text-ink-primary' }}"
            >
                <span>Undangan Masuk</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $tab === 'invitations' ? 'bg-white/20 text-white' : 'bg-surface-canvas text-ink-secondary' }}">
                    {{ $invitations->count() }}
                </span>
            </a>

            <a
                href="{{ route('recruitment.index', ['tab' => 'applications']) }}"
                class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3.5 py-2 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary sm:px-4 sm:text-sm {{ $tab === 'applications' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:bg-surface-canvas hover:text-ink-primary' }}"
            >
                <span>Lamaran Saya</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $tab === 'applications' ? 'bg-white/20 text-white' : 'bg-surface-canvas text-ink-secondary' }}">
                    {{ $joinRequests->count() }}
                </span>
            </a>
        </nav>

        <!-- ============================================================= -->
        <!-- TAB 1: UNDANGAN MASUK                                         -->
        <!-- ============================================================= -->
        @if ($tab === 'invitations')
            @if ($invitations->isEmpty())
                <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <x-empty-state
                        title="Belum ada undangan tim masuk"
                        description="Pastikan profilmu sudah lengkap minimal 70% dan status ketersediaan aktif agar Ketua Tim dapat mengundangmu."
                    >
                        <x-button :href="route('student.profile.edit')" variant="primary" size="md">
                            Periksa Profil Saya
                        </x-button>
                        <x-button :href="route('competitions.index')" variant="outline" size="md">
                            Lihat Lomba Aktif
                        </x-button>
                    </x-empty-state>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($invitations as $invitation)
                        @php
                            $isPending = $invitation->status === RequestStatus::PENDING;
                            $isExpiredNow = $invitation->expires_at !== null && $invitation->expires_at->isPast();
                            $effectiveStatus = ($isPending && $isExpiredNow) ? RequestStatus::EXPIRED : $invitation->status;
                            $badge = $statusBadge($effectiveStatus);
                            $canRespond = $isPending && ! $isExpiredNow;
                            $isUrgentExpiry = $canRespond && $invitation->expires_at !== null && $invitation->expires_at->diffInHours(now(), false) >= -24;
                        @endphp

                        <article class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/35">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-badge :variant="$badge['variant']">{{ $badge['label'] }}</x-badge>
                                        <span class="rounded-lg bg-brand-mint/75 px-2.5 py-0.5 text-xs font-semibold text-brand-dark">
                                            Posisi: {{ $invitation->requirement?->role_name ?? $invitation->role_name }}
                                        </span>
                                        @if ($invitation->expires_at)
                                            <span class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $isUrgentExpiry ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-border-subtle bg-surface-canvas text-ink-secondary' }}">
                                                @if ($canRespond)
                                                    Berlaku hingga {{ DateTimeHelper::formatDateTimeWib($invitation->expires_at) }}
                                                @else
                                                    Batas: {{ DateTimeHelper::formatDateTimeWib($invitation->expires_at) }}
                                                @endif
                                            </span>
                                        @endif
                                    </div>

                                    <h2 class="mt-3 text-base font-bold text-ink-primary">
                                        @if ($invitation->team)
                                            <a href="{{ route('teams.public.show', $invitation->team) }}" class="transition hover:text-brand-primary">
                                                {{ $invitation->team->name }}
                                            </a>
                                        @else
                                            Tim tidak lagi tersedia
                                        @endif
                                    </h2>

                                    <p class="mt-0.5 text-xs text-ink-secondary">
                                        {{ $invitation->team?->competition?->name }}
                                        @if ($invitation->sender)
                                            &middot; Diundang oleh <strong class="text-ink-primary">{{ $invitation->sender->name }}</strong>
                                        @endif
                                        &middot; {{ DateTimeHelper::formatDateTimeWib($invitation->created_at) }}
                                    </p>

                                    @if ($invitation->message)
                                        <blockquote class="mt-3 rounded-xl border border-border-subtle bg-surface-canvas px-4 py-3 text-xs leading-relaxed text-ink-primary">
                                            "{{ $invitation->message }}"
                                        </blockquote>
                                    @endif
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex shrink-0 flex-wrap items-center gap-2 lg:flex-col lg:items-stretch lg:w-48">
                                    @if ($invitation->team)
                                        <x-button :href="route('teams.public.show', $invitation->team)" variant="secondary" size="sm" class="w-full">
                                            Lihat Profil Tim
                                        </x-button>
                                    @endif

                                    @if ($canRespond)
                                        <x-button
                                            type="button"
                                            variant="primary"
                                            size="sm"
                                            class="w-full"
                                            @click="$dispatch('open-modal', 'accept-inv-{{ $invitation->id }}')"
                                        >
                                            Terima Undangan
                                        </x-button>

                                        <x-button
                                            type="button"
                                            variant="danger"
                                            size="sm"
                                            class="w-full"
                                            @click="$dispatch('open-modal', 'reject-inv-{{ $invitation->id }}')"
                                        >
                                            Tolak
                                        </x-button>

                                        <x-confirm-modal
                                            :name="'accept-inv-'.$invitation->id"
                                            title="Terima Undangan Tim?"
                                            :message="'Kamu akan resmi bergabung sebagai '.($invitation->requirement?->role_name ?? $invitation->role_name).' di '.($invitation->team?->name ?? 'tim ini').'. Seluruh lamaran & undangan lain yang menunggu pada kompetisi yang sama akan otomatis dibatalkan.'"
                                            variant="primary"
                                        >
                                            <form method="POST" action="{{ route('invitations.accept', $invitation) }}">
                                                @csrf
                                                <x-button type="submit" variant="primary" size="sm">Ya, Gabung Tim</x-button>
                                            </form>
                                        </x-confirm-modal>

                                        <x-confirm-modal
                                            :name="'reject-inv-'.$invitation->id"
                                            title="Tolak Undangan Ini?"
                                            :message="'Undangan dari '.($invitation->team?->name ?? 'tim ini').' akan ditolak dan Ketua Tim akan menerima notifikasi.'"
                                            variant="danger"
                                        >
                                            <form method="POST" action="{{ route('invitations.reject', $invitation) }}">
                                                @csrf
                                                <x-button type="submit" variant="danger" size="sm">Ya, Tolak Undangan</x-button>
                                            </form>
                                        </x-confirm-modal>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        @endif

        <!-- ============================================================= -->
        <!-- TAB 2: LAMARAN SAYA                                           -->
        <!-- ============================================================= -->
        @if ($tab === 'applications')
            @if ($joinRequests->isEmpty())
                <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <x-empty-state
                        title="Kamu belum pernah mengirim lamaran tim"
                        description="Jelajahi daftar kompetisi aktif, temukan tim yang membuka posisi sesuai keahlianmu, dan kirim permintaan gabung."
                    >
                        <x-button :href="route('competitions.index')" variant="primary" size="md">
                            Jelajahi Lomba & Tim
                        </x-button>
                    </x-empty-state>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($joinRequests as $joinRequest)
                        @php
                            $badge = $statusBadge($joinRequest->status);
                            $isPending = $joinRequest->status === RequestStatus::PENDING;
                        @endphp

                        <article class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/35">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-badge :variant="$badge['variant']">{{ $badge['label'] }}</x-badge>
                                        <span class="rounded-lg bg-brand-mint/75 px-2.5 py-0.5 text-xs font-semibold text-brand-dark">
                                            Posisi: {{ $joinRequest->requirement?->role_name ?? $joinRequest->role_name }}
                                        </span>
                                        <span class="text-[11px] font-medium tabular-nums text-ink-secondary">
                                            Dikirim {{ DateTimeHelper::formatDateTimeWib($joinRequest->created_at) }}
                                        </span>
                                    </div>

                                    <h2 class="mt-3 text-base font-bold text-ink-primary">
                                        @if ($joinRequest->team)
                                            <a href="{{ route('teams.public.show', $joinRequest->team) }}" class="transition hover:text-brand-primary">
                                                {{ $joinRequest->team->name }}
                                            </a>
                                        @else
                                            Tim tidak lagi tersedia
                                        @endif
                                    </h2>

                                    <p class="mt-0.5 text-xs text-ink-secondary">
                                        {{ $joinRequest->team?->competition?->name }}
                                        @if ($joinRequest->team?->leader)
                                            &middot; Ketua: <strong class="text-ink-primary">{{ $joinRequest->team->leader->name }}</strong>
                                        @endif
                                    </p>

                                    @if ($joinRequest->message)
                                        <blockquote class="mt-3 rounded-xl border border-border-subtle bg-surface-canvas px-4 py-3 text-xs leading-relaxed text-ink-primary">
                                            "{{ $joinRequest->message }}"
                                        </blockquote>
                                    @endif

                                    @if ($joinRequest->cancel_reason)
                                        <p class="mt-2.5 text-xs font-medium text-ink-secondary">
                                            Catatan: <span class="text-ink-primary">{{ $joinRequest->cancel_reason }}</span>
                                        </p>
                                    @endif
                                </div>

                                <div class="flex shrink-0 flex-wrap items-center gap-2 lg:flex-col lg:items-stretch lg:w-48">
                                    @if ($joinRequest->team)
                                        <x-button
                                            :href="$joinRequest->status === RequestStatus::ACCEPTED ? route('teams.show', $joinRequest->team) : route('teams.public.show', $joinRequest->team)"
                                            variant="secondary"
                                            size="sm"
                                            class="w-full"
                                        >
                                            {{ $joinRequest->status === RequestStatus::ACCEPTED ? 'Buka Halaman Tim' : 'Lihat Profil Tim' }}
                                        </x-button>
                                    @endif

                                    @if ($isPending)
                                        <x-button
                                            type="button"
                                            variant="danger"
                                            size="sm"
                                            class="w-full"
                                            @click="$dispatch('open-modal', 'cancel-jr-{{ $joinRequest->id }}')"
                                        >
                                            Batalkan Lamaran
                                        </x-button>

                                        <x-confirm-modal
                                            :name="'cancel-jr-'.$joinRequest->id"
                                            title="Batalkan Lamaran Ini?"
                                            :message="'Permintaan gabung kamu ke '.($joinRequest->team?->name ?? 'tim ini').' akan dibatalkan.'"
                                            variant="danger"
                                        >
                                            <form method="POST" action="{{ route('join-requests.cancel', $joinRequest) }}">
                                                @csrf
                                                <x-button type="submit" variant="danger" size="sm">Ya, Batalkan</x-button>
                                            </form>
                                        </x-confirm-modal>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
@endsection
