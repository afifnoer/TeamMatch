@extends('layouts.app')

@section('title', 'Pengawasan '.$team->name.' — Panel Admin — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Pengawasan Tim', 'url' => route('admin.teams.index')],
        ['label' => $team->name],
    ]" />
@endsection

@section('content')
    @php
        use App\Enums\TeamStatus;
        use App\Support\DateTimeHelper;

        $teamStatusVariant = match ($team->status) {
            TeamStatus::OPEN => 'success',
            TeamStatus::FULL => 'warning',
            default => 'neutral',
        };
    @endphp

    <div
        x-data="{
            emergencyModalOpen: {{ $errors->has('reason') ? 'true' : 'false' }},
            emergencyTitle: @js(old('emergency_title', 'Konfirmasi Intervensi Darurat Admin')),
            emergencyDesc: @js(old('emergency_desc', 'Setiap tindakan intervensi darurat akan dicatat ke Audit Log dan mengirim notifikasi ke pihak terdampak.')),
            emergencyActionUrl: @js(old('emergency_url', '')),
            emergencyReason: @js(old('reason', '')),
            openEmergencyModal(url, title, desc) {
                this.emergencyActionUrl = url;
                this.emergencyTitle = title;
                this.emergencyDesc = desc;
                this.emergencyReason = '';
                this.emergencyModalOpen = true;
            }
        }"
        class="space-y-6"
    >
        <!-- Clean Page Header -->
        <header class="flex flex-col gap-4 border-b border-border-subtle pb-5 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge :variant="$teamStatusVariant" dot="true">Tim {{ $team->status->value }}</x-badge>
                    <x-badge variant="neutral">Lomba {{ $team->competition->status->value }}</x-badge>
                    <x-badge variant="warning">Mode Pengawasan Admin</x-badge>
                </div>
                <h1 class="mt-2.5 text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                    {{ $team->name }}
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Kompetisi: <strong class="font-semibold text-ink-primary">{{ $team->competition->name }}</strong>
                    &middot; Batas: <span class="tabular-nums">{{ DateTimeHelper::formatDateTimeWib($team->competition->registration_end) }}</span>
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <x-button
                    type="button"
                    variant="danger"
                    size="sm"
                    x-on:click="openEmergencyModal({{ \Illuminate\Support\Js::from(route('admin.teams.destroy', $team)) }}, 'Bubarkan Tim (Intervensi Darurat)?', {{ \Illuminate\Support\Js::from('Tim '.$team->name.' akan dihapus permanen, seluruh permintaan tertunda dibatalkan, dan semua anggota serta dosen akan menerima notifikasi.') }})"
                >
                    Bubarkan Tim
                </x-button>
            </div>
        </header>

        <!-- Deskripsi Tim -->
        <section class="rounded-xl border border-border-subtle bg-white p-5">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Deskripsi &amp; Rencana Tim</h2>
            <p class="mt-2 text-sm leading-relaxed text-ink-primary">
                {{ $team->description }}
            </p>
        </section>

        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Daftar Anggota + Intervensi Keluarkan -->
            <section class="overflow-hidden rounded-xl border border-border-subtle bg-white lg:col-span-7">
                <div class="flex items-center justify-between border-b border-border-subtle px-5 py-4">
                    <h2 class="text-sm font-bold text-ink-primary sm:text-base">Anggota Aktif Tim</h2>
                    <x-badge variant="info" class="tabular-nums">{{ $team->activeMembers->count() }} / {{ $team->max_members }} Slot</x-badge>
                </div>

                <div class="divide-y divide-border-subtle/80">
                    @foreach ($team->activeMembers as $member)
                        @php
                            $mUser = $member->user;
                            $isLeader = (int) $team->leader_id === (int) $member->user_id;
                            $mInitials = collect(explode(' ', trim((string) ($mUser?->name ?? 'U'))))
                                ->filter()
                                ->take(2)
                                ->map(fn (string $part) => strtoupper(mb_substr($part, 0, 1)))
                                ->implode('');
                        @endphp
                        <div class="flex items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-slate-50/75">
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-ink-primary">
                                    {{ $mInitials }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <p class="truncate text-sm font-semibold text-ink-primary">{{ $mUser?->name }}</p>
                                        @if ($isLeader)
                                            <x-badge variant="info">Ketua Tim</x-badge>
                                        @endif
                                        <x-badge variant="success">
                                            {{ $member->requirement?->role_name ?? $member->role_name }}
                                        </x-badge>
                                    </div>
                                    <p class="mt-0.5 truncate text-xs text-ink-secondary">
                                        {{ $mUser?->email }} &middot; NIM {{ $mUser?->studentProfile?->nim ?? '-' }} &middot; {{ $mUser?->studentProfile?->prodi ?? '-' }}
                                    </p>
                                </div>
                            </div>

                            @if (! $isLeader && $mUser)
                                <x-button
                                    type="button"
                                    variant="danger"
                                    size="xs"
                                    class="shrink-0"
                                    x-on:click="openEmergencyModal({{ \Illuminate\Support\Js::from(route('admin.teams.members.remove', [$team, $mUser])) }}, 'Keluarkan Anggota dari Tim?', {{ \Illuminate\Support\Js::from($mUser->name.' akan dikeluarkan dari tim '.$team->name.' dan ruang chat tim.') }})"
                                >
                                    Keluarkan
                                </x-button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- Dosen Pembimbing + Intervensi Lepas -->
            <section class="overflow-hidden rounded-xl border border-border-subtle bg-white lg:col-span-5">
                <div class="border-b border-border-subtle px-5 py-4">
                    <h2 class="text-sm font-bold text-ink-primary sm:text-base">Dosen Pembimbing</h2>
                </div>

                <div class="p-5">
                    @if ($team->advisor)
                        <div class="rounded-lg border border-border-subtle bg-slate-50/70 p-4">
                            <x-badge variant="success" dot="true">Pembimbing Aktif</x-badge>
                            <p class="mt-2.5 text-sm font-semibold text-ink-primary">{{ $team->advisor->name }}</p>
                            <p class="mt-0.5 text-xs text-ink-secondary">{{ $team->advisor->email }}</p>
                            @if ($team->advisor->lecturerProfile?->prodi)
                                <p class="mt-1 text-xs text-ink-secondary">{{ $team->advisor->lecturerProfile->prodi }}</p>
                            @endif

                            <div class="mt-4 border-t border-border-subtle pt-3.5">
                                <x-button
                                    type="button"
                                    variant="danger"
                                    size="sm"
                                    class="w-full"
                                    x-on:click="openEmergencyModal({{ \Illuminate\Support\Js::from(route('admin.teams.advisor.detach', $team)) }}, 'Lepas Dosen Pembimbing?', {{ \Illuminate\Support\Js::from($team->advisor->name.' akan dilepas dari pembimbingan '.$team->name.' dan dikeluarkan dari ruang chat tim.') }})"
                                >
                                    Lepas Pembimbing
                                </x-button>
                            </div>
                        </div>
                    @else
                        <p class="text-xs leading-relaxed text-ink-secondary">
                            Tim ini belum memiliki Dosen Pembimbing aktif.
                        </p>
                    @endif

                    <div class="mt-4 rounded-lg border border-amber-200 border-l-4 border-l-amber-500 bg-amber-50/70 p-3.5 text-xs leading-relaxed text-amber-900">
                        <strong class="font-semibold">Catatan Audit:</strong> Seluruh aksi intervensi darurat Admin wajib menyertakan alasan minimal 5 karakter dan otomatis tersimpan permanen di Riwayat Aktivitas.
                    </div>
                </div>
            </section>
        </div>

        <!-- Modal Intervensi Darurat Wajib Alasan -->
        <div
            x-show="emergencyModalOpen"
            x-cloak
            @keydown.escape.window="emergencyModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Intervensi Darurat Admin"
        >
            <div x-show="emergencyModalOpen" x-transition.opacity @click="emergencyModalOpen = false" class="fixed inset-0 bg-slate-900/45"></div>

            <div x-show="emergencyModalOpen" x-transition class="relative z-10 w-full max-w-md overflow-hidden rounded-xl border border-border-subtle bg-white shadow-xl">
                <form method="POST" :action="emergencyActionUrl">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="emergency_title" :value="emergencyTitle">
                    <input type="hidden" name="emergency_desc" :value="emergencyDesc">
                    <input type="hidden" name="emergency_url" :value="emergencyActionUrl">

                    <div class="p-5 sm:p-6">
                        <h3 class="text-base font-bold text-red-700" x-text="emergencyTitle"></h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-ink-secondary" x-text="emergencyDesc"></p>

                        <div class="mt-4">
                            <label for="emergency_reason" class="block text-xs font-semibold text-ink-primary">
                                Alasan Intervensi Darurat <span class="text-red-600">*</span>
                            </label>
                            <textarea
                                id="emergency_reason"
                                name="reason"
                                rows="3"
                                required
                                minlength="5"
                                maxlength="500"
                                x-model="emergencyReason"
                                placeholder="Jelaskan alasan tindakan darurat ini (min. 5 karakter)..."
                                class="mt-1.5 block w-full rounded-lg border border-border-subtle bg-white px-3 py-2 text-sm text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                            ></textarea>
                            @error('reason')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-border-subtle bg-slate-50/75 px-5 py-3.5 sm:px-6">
                        <x-button type="button" variant="secondary" size="sm" @click="emergencyModalOpen = false">Batal</x-button>
                        <x-button type="submit" variant="danger" size="sm">Jalankan Intervensi</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
