@extends('layouts.app')

@section('title', 'Pengawasan '.$team->name.' — Panel Admin — TeamMatch')
@section('breadcrumb', 'Pengawasan Tim / '.$team->name)

@section('content')
    @php
        use App\Enums\TeamStatus;
        use App\Support\DateTimeHelper;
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
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('admin.teams.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-secondary hover:text-brand-dark">
                &larr; Kembali ke Pengawasan Tim
            </a>
            <x-badge variant="warning">Mode Pengawasan &amp; Intervensi Admin</x-badge>
        </div>

        <!-- Team Header -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge :variant="$team->status === TeamStatus::OPEN ? 'success' : ($team->status === TeamStatus::FULL ? 'warning' : 'neutral')">
                            Tim {{ $team->status->value }}
                        </x-badge>
                        <x-badge variant="neutral">Lomba {{ $team->competition->status->value }}</x-badge>
                    </div>
                    <h1 class="mt-2.5 text-xl font-extrabold text-ink-primary lg:text-2xl">{{ $team->name }}</h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Kompetisi: <strong class="text-ink-primary">{{ $team->competition->name }}</strong>
                        &middot; Batas: <span class="tabular-nums">{{ DateTimeHelper::formatDateTimeWib($team->competition->registration_end) }}</span>
                    </p>
                </div>

                <x-button
                    type="button"
                    variant="danger"
                    size="sm"
                    @click="openEmergencyModal(
                        @js(route('admin.teams.destroy', $team)),
                        'Bubarkan Tim (Intervensi Darurat)?',
                        @js('Tim '.$team->name.' akan dihapus permanen, seluruh permintaan tertunda dibatalkan, dan semua anggota serta dosen akan menerima notifikasi.')
                    )"
                >
                    Bubarkan Tim (Darurat)
                </x-button>
            </div>

            <p class="mt-4 rounded-xl border border-border-subtle bg-surface-canvas/70 p-4 text-sm leading-relaxed text-ink-primary">
                {{ $team->description }}
            </p>
        </section>

        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Daftar Anggota + Intervensi Keluarkan -->
            <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs lg:col-span-7">
                <div class="flex items-center justify-between border-b border-border-subtle pb-4">
                    <h2 class="text-base font-bold text-ink-primary">Anggota Aktif Tim</h2>
                    <x-badge variant="info" class="tabular-nums">{{ $team->activeMembers->count() }} / {{ $team->max_members }}</x-badge>
                </div>

                <div class="mt-4 space-y-3">
                    @foreach ($team->activeMembers as $member)
                        @php
                            $mUser = $member->user;
                            $isLeader = (int) $team->leader_id === (int) $member->user_id;
                        @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border-subtle bg-surface-canvas/70 p-3.5">
                            <div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="text-sm font-bold text-ink-primary">{{ $mUser?->name }}</p>
                                    @if ($isLeader)
                                        <x-badge variant="info">Ketua Tim</x-badge>
                                    @endif
                                    <span class="rounded bg-brand-mint px-2 py-0.5 text-[11px] font-semibold text-brand-dark">
                                        {{ $member->requirement?->role_name ?? $member->role_name }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    {{ $mUser?->email }} &middot; NIM: {{ $mUser?->studentProfile?->nim ?? '-' }} &middot; {{ $mUser?->studentProfile?->prodi ?? '-' }}
                                </p>
                            </div>

                            @if (! $isLeader && $mUser)
                                <x-button
                                    type="button"
                                    variant="danger"
                                    size="sm"
                                    @click="openEmergencyModal(
                                        @js(route('admin.teams.members.remove', [$team, $mUser])),
                                        'Keluarkan Anggota dari Tim?',
                                        @js($mUser->name.' akan dikeluarkan dari tim '.$team->name.' dan ruang chat tim.')
                                    )"
                                >
                                    Keluarkan
                                </x-button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- Dosen Pembimbing + Intervensi Lepas -->
            <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs lg:col-span-5">
                <h2 class="border-b border-border-subtle pb-4 text-base font-bold text-ink-primary">Dosen Pembimbing</h2>

                @if ($team->advisor)
                    <div class="mt-4 rounded-xl border border-brand-light bg-brand-mint/30 p-4">
                        <x-badge variant="success">Pembimbing Aktif</x-badge>
                        <p class="mt-2 text-sm font-bold text-ink-primary">{{ $team->advisor->name }}</p>
                        <p class="text-xs text-ink-secondary">{{ $team->advisor->email }}</p>
                        @if ($team->advisor->lecturerProfile?->prodi)
                            <p class="mt-1 text-xs text-ink-secondary">{{ $team->advisor->lecturerProfile->prodi }}</p>
                        @endif

                        <div class="mt-4">
                            <x-button
                                type="button"
                                variant="danger"
                                size="sm"
                                class="w-full"
                                @click="openEmergencyModal(
                                    @js(route('admin.teams.advisor.detach', $team)),
                                    'Lepas Dosen Pembimbing?',
                                    @js($team->advisor->name.' akan dilepas dari pembimbingan '.$team->name.' dan dikeluarkan dari ruang chat tim.')
                                )"
                            >
                                Lepas Pembimbing (Darurat)
                            </x-button>
                        </div>
                    </div>
                @else
                    <p class="mt-4 text-xs text-ink-secondary">Tim ini belum memiliki Dosen Pembimbing aktif.</p>
                @endif

                <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900">
                    <strong>Catatan Audit (`NFR-06` &amp; `DEC-10`):</strong> Seluruh aksi intervensi darurat Admin wajib menyertakan alasan minimal 5 karakter dan otomatis tercatat pada Audit Log secara immutable.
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
            <div x-show="emergencyModalOpen" x-transition.opacity @click="emergencyModalOpen = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>

            <div x-show="emergencyModalOpen" x-transition class="relative z-10 w-full max-w-md rounded-2xl border border-border-subtle bg-white p-6 shadow-xl">
                <h3 class="text-base font-bold text-red-700" x-text="emergencyTitle"></h3>
                <p class="mt-1 text-xs leading-relaxed text-ink-secondary" x-text="emergencyDesc"></p>

                <form method="POST" :action="emergencyActionUrl" class="mt-4 space-y-4">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="emergency_title" :value="emergencyTitle">
                    <input type="hidden" name="emergency_desc" :value="emergencyDesc">
                    <input type="hidden" name="emergency_url" :value="emergencyActionUrl">

                    <div>
                        <label for="emergency_reason" class="block text-xs font-semibold text-ink-primary">
                            Alasan Intervensi Darurat (Wajib untuk Audit Log) <span class="text-red-600">*</span>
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
                            class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                        ></textarea>
                        @error('reason')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2">
                        <x-button type="button" variant="secondary" size="sm" @click="emergencyModalOpen = false">Batal</x-button>
                        <x-button type="submit" variant="danger" size="sm">Jalankan Intervensi</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
