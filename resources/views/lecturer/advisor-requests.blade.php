@extends('layouts.app')

@section('title', 'Pengajuan Bimbingan — TeamMatch')
@section('breadcrumb', 'Pengajuan Bimbingan')

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Enums\RequestStatus;
        use App\Support\DateTimeHelper;

        $statusBadge = static fn (RequestStatus $status): array => match ($status) {
            RequestStatus::PENDING => ['label' => 'Menunggu', 'variant' => 'warning'],
            RequestStatus::ACCEPTED => ['label' => 'Diterima', 'variant' => 'success'],
            RequestStatus::REJECTED => ['label' => 'Ditolak', 'variant' => 'error'],
            RequestStatus::CANCELLED => ['label' => 'Dibatalkan', 'variant' => 'neutral'],
            RequestStatus::EXPIRED => ['label' => 'Kedaluwarsa', 'variant' => 'neutral'],
        };
    @endphp

    <div
        x-data="{
            rejectModalOpen: {{ $errors->has('rejection_reason') && old('reject_action_url') ? 'true' : 'false' }},
            rejectActionUrl: @js(old('reject_action_url', '')),
            rejectTeamName: @js(old('reject_team_name', '')),
            rejectionReason: @js(old('rejection_reason', '')),
            openRejectModal(url, teamName) {
                this.rejectActionUrl = url;
                this.rejectTeamName = teamName;
                this.rejectionReason = '';
                this.rejectModalOpen = true;
            }
        }"
        class="space-y-6"
    >
        <!-- Page Header -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        Pengajuan Bimbingan Masuk
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Tinjau detail tim, ide lomba, dan anggota sebelum menerima atau menolak pembimbingan. Anda dapat membimbing banyak tim sekaligus.
                    </p>
                </div>

                <!-- Tab Switcher -->
                <div class="inline-flex rounded-xl border border-border-subtle bg-surface-canvas p-1">
                    <a
                        href="{{ route('lecturer.requests.index', ['tab' => 'pending']) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ $tab === 'pending' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:text-ink-primary' }}"
                    >
                        <span>Menunggu Respons</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $tab === 'pending' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">
                            {{ $pendingRequests->count() }}
                        </span>
                    </a>
                    <a
                        href="{{ route('lecturer.requests.index', ['tab' => 'history']) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ $tab === 'history' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:text-ink-primary' }}"
                    >
                        <span>Riwayat</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $tab === 'history' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                            {{ $historyRequests->count() }}
                        </span>
                    </a>
                </div>
            </div>
        </section>

        @if ($tab === 'pending')
            @if ($pendingRequests->isEmpty())
                <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <x-empty-state
                        title="Tidak ada pengajuan yang menunggu"
                        description="Saat ketua tim mahasiswa mengajukan permohonan pembimbingan kepada Anda, daftar pengajuan akan tampil di halaman ini."
                    />
                </section>
            @else
                <div class="space-y-4">
                    @foreach ($pendingRequests as $req)
                        @php
                            $team = $req->team;
                            $competition = $team?->competition;
                            $canAccept = $team !== null && $competition?->status === CompetitionStatus::OPEN && $team->advisor_id === null;
                        @endphp

                        <article class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                                <div class="min-w-0 flex-1 space-y-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-badge variant="warning">Menunggu Konfirmasi</x-badge>
                                        @if ($competition)
                                            <x-badge :variant="$competition->status === CompetitionStatus::OPEN ? 'success' : 'neutral'">
                                                {{ $competition->name }} ({{ $competition->status->value }})
                                            </x-badge>
                                        @endif
                                        <span class="text-xs font-medium tabular-nums text-ink-secondary">
                                            Batas respons: {{ DateTimeHelper::formatDateTimeWib($req->expires_at) }}
                                        </span>
                                    </div>

                                    <div>
                                        <h2 class="text-lg font-extrabold text-ink-primary">{{ $team?->name ?? 'Tim Tidak Ditemukan' }}</h2>
                                        <p class="mt-0.5 text-xs text-ink-secondary">
                                            Diajukan oleh Ketua Tim <strong class="text-ink-primary">{{ $req->sender?->name }}</strong>
                                            &middot;
                                            <span class="tabular-nums">{{ $team?->active_members_count ?? 0 }} / {{ $team?->max_members ?? 0 }} anggota</span>
                                        </p>
                                    </div>

                                    @if ($team?->description)
                                        <div class="rounded-xl border border-border-subtle bg-surface-canvas/70 p-3.5">
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-secondary">Deskripsi Ide Tim</p>
                                            <p class="mt-1 text-xs leading-relaxed text-ink-primary">{{ $team->description }}</p>
                                        </div>
                                    @endif

                                    <div class="rounded-xl border border-brand-light bg-brand-mint/30 p-3.5">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-brand-dark">Pesan Ketua Tim</p>
                                        <p class="mt-1 text-xs leading-relaxed text-ink-primary">"{{ $req->message }}"</p>
                                    </div>

                                    @if ($team && $team->activeMembers->isNotEmpty())
                                        <div>
                                            <p class="text-xs font-semibold text-ink-secondary">Anggota Tim Aktif:</p>
                                            <div class="mt-2 flex flex-wrap gap-2">
                                                @foreach ($team->activeMembers as $member)
                                                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-border-subtle bg-surface-canvas px-2.5 py-1 text-xs text-ink-primary">
                                                        <span class="font-semibold">{{ $member->user?->name }}</span>
                                                        @if ($member->user?->studentProfile?->prodi)
                                                            <span class="text-ink-secondary">&middot; {{ $member->user->studentProfile->prodi }}</span>
                                                        @endif
                                                        <span class="rounded bg-brand-mint px-1.5 py-0.5 text-[10px] font-semibold text-brand-dark">
                                                            {{ $member->requirement?->role_name ?? $member->role_name }}
                                                        </span>
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex shrink-0 flex-row gap-2 lg:flex-col lg:items-stretch">
                                    <x-button
                                        type="button"
                                        variant="primary"
                                        size="sm"
                                        :disabled="! $canAccept"
                                        @click="$dispatch('open-modal', 'accept-advisor-req-{{ $req->id }}')"
                                    >
                                        Terima Bimbingan
                                    </x-button>

                                    <x-button
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        :data-reject-url="route('advisor-requests.reject', $req)"
                                        :data-team-name="$team?->name ?? 'tim ini'"
                                        @click="openRejectModal($el.dataset.rejectUrl, $el.dataset.teamName)"
                                    >
                                        Tolak
                                    </x-button>
                                </div>
                            </div>

                            <x-confirm-modal
                                :name="'accept-advisor-req-'.$req->id"
                                title="Terima Pengajuan Pembimbingan?"
                                :message="'Anda akan resmi menjadi Dosen Pembimbing '.($team?->name ?? 'tim ini').' dan otomatis tergabung ke ruang chat tim.'"
                                variant="primary"
                            >
                                <form method="POST" action="{{ route('advisor-requests.accept', $req) }}">
                                    @csrf
                                    <x-button type="submit" variant="primary" size="sm">Ya, Terima Pembimbingan</x-button>
                                </form>
                            </x-confirm-modal>
                        </article>
                    @endforeach
                </div>
            @endif
        @else
            @if ($historyRequests->isEmpty())
                <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <x-empty-state
                        title="Belum ada riwayat pengajuan"
                        description="Pengajuan yang sudah Anda terima, tolak, dibatalkan, atau kedaluwarsa akan tersimpan di tab ini."
                    />
                </section>
            @else
                <div class="space-y-3">
                    @foreach ($historyRequests as $req)
                        @php
                            $isExpiredNow = $req->status === RequestStatus::PENDING && $req->expires_at !== null && $req->expires_at->isPast();
                            $effStatus = $isExpiredNow ? RequestStatus::EXPIRED : $req->status;
                            $badge = $statusBadge($effStatus);
                        @endphp
                        <article class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h2 class="text-sm font-bold text-ink-primary">{{ $req->team?->name ?? 'Tim Dihapus' }}</h2>
                                    <p class="mt-0.5 text-xs text-ink-secondary">
                                        {{ $req->team?->competition?->name ?? '-' }} &middot; Ketua: {{ $req->sender?->name ?? '-' }}
                                        &middot;
                                        <span class="tabular-nums">{{ DateTimeHelper::formatDateTimeWib($req->created_at) }}</span>
                                    </p>
                                </div>
                                <x-badge :variant="$badge['variant']">{{ $badge['label'] }}</x-badge>
                            </div>
                            <p class="mt-2.5 text-xs text-ink-primary">"{{ $req->message }}"</p>
                            @if ($req->rejection_reason)
                                <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                                    <span class="font-semibold">Alasan Penolakan Anda:</span> {{ $req->rejection_reason }}
                                </p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        @endif

        <!-- Modal Tolak Pengajuan (Alasan Opsional Maks. 300 Karakter) -->
        <div
            x-show="rejectModalOpen"
            x-cloak
            @keydown.escape.window="rejectModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Tolak Pengajuan Pembimbingan"
        >
            <div
                x-show="rejectModalOpen"
                x-transition.opacity
                @click="rejectModalOpen = false"
                class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"
            ></div>

            <div
                x-show="rejectModalOpen"
                x-transition
                class="relative z-10 w-full max-w-md rounded-2xl border border-border-subtle bg-white p-6 shadow-xl"
            >
                <h3 class="text-base font-bold text-ink-primary">Tolak Pengajuan Pembimbingan?</h3>
                <p class="mt-1 text-xs text-ink-secondary">
                    Tim <strong class="text-ink-primary" x-text="rejectTeamName"></strong> akan menerima notifikasi dan dapat langsung mengajukan ke dosen pembimbing lain.
                </p>

                <form method="POST" :action="rejectActionUrl" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="reject_action_url" :value="rejectActionUrl">
                    <input type="hidden" name="reject_team_name" :value="rejectTeamName">
                    <div>
                        <label for="rejection_reason" class="block text-xs font-semibold text-ink-primary">
                            Alasan Penolakan (Opsional, maks. 300 karakter)
                        </label>
                        <textarea
                            id="rejection_reason"
                            name="rejection_reason"
                            rows="3"
                            maxlength="300"
                            x-model="rejectionReason"
                            placeholder="Contoh: Jadwal bimbingan semester ini sedang penuh / topik kurang sesuai bidang riset."
                            class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                        ></textarea>
                        @error('rejection_reason')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2">
                        <x-button type="button" variant="secondary" size="sm" @click="rejectModalOpen = false">Batal</x-button>
                        <x-button type="submit" variant="danger" size="sm">Ya, Tolak Pengajuan</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
