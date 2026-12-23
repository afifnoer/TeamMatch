@extends('layouts.app')

@section('title', 'Profil Dosen — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('lecturer.dashboard')],
        ['label' => 'Profil Dosen Pembimbing'],
    ]" />
@endsection

@section('content')
    @php
        use App\Enums\AdvisingStatus;

        $selectedStatus = old('advising_status', $profile?->advising_status?->value ?? AdvisingStatus::AVAILABLE->value);
        $selectedProdi = old('prodi', $profile?->prodi ?? '');
        $initialExpertise = (string) old('expertise', $profile?->expertise ?? '');
        $initialBio = (string) old('bio', $profile?->bio ?? '');

        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    @endphp

    <div
        x-data="{
            advisingStatus: @js($selectedStatus),
            prodi: @js($selectedProdi),
            expertise: @js($initialExpertise),
            bio: @js($initialBio),
            submitting: false,
            get isAvailable() {
                return this.advisingStatus === @js(AdvisingStatus::AVAILABLE->value);
            },
            get expertiseTags() {
                return this.expertise
                    .split(',')
                    .map(item => item.trim())
                    .filter(Boolean)
                    .slice(0, 8);
            }
        }"
        class="space-y-6"
    >
        <!-- Clean Page Header -->
        <header class="flex flex-col gap-4 border-b border-border-subtle pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                    Profil Dosen Pembimbing
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Informasi ini tampil pada Direktori Dosen Pembimbing agar Ketua Tim dapat memilih pembimbing yang sesuai bidang lomba.
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <x-button :href="route('lecturer.teams.index')" variant="secondary" size="sm">
                    Lihat Tim Bimbingan
                </x-button>
            </div>
        </header>

        <!-- Main 2-Column Layout -->
        <div class="grid gap-6 lg:grid-cols-12 lg:items-start">

            <!-- Left Sticky Column: Identity & Live Directory Preview -->
            <aside class="space-y-5 lg:col-span-4 lg:sticky lg:top-22">
                <!-- Kartu Identitas Dosen -->
                <section class="overflow-hidden rounded-xl border border-border-subtle bg-white">
                    <div class="p-5">
                        <div class="flex items-start gap-3.5">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-brand-mint text-lg font-extrabold text-brand-dark">
                                {{ $initials }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <h2 class="text-base font-bold leading-snug text-ink-primary">{{ $user->name }}</h2>
                                <p class="mt-0.5 truncate text-xs text-ink-secondary" x-text="prodi || 'Program studi belum diatur'"></p>
                                <div class="mt-2">
                                    <span
                                        :class="isAvailable ? 'bg-emerald-50 text-brand-dark ring-brand-primary/20' : 'bg-slate-100 text-slate-700 ring-slate-300/60'"
                                        class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-[11px] font-semibold leading-5 ring-1 ring-inset"
                                    >
                                        <span
                                            :class="isAvailable ? 'bg-brand-primary' : 'bg-slate-400'"
                                            class="h-1.5 w-1.5 shrink-0 rounded-full"
                                            aria-hidden="true"
                                        ></span>
                                        <span x-text="isAvailable ? 'Bersedia Membimbing' : 'Penuh'"></span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <dl class="mt-4 space-y-2.5 border-t border-border-subtle pt-4 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-ink-secondary">Email Institusi</dt>
                                <dd class="truncate font-medium text-ink-primary" title="{{ $user->email }}">{{ $user->email }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-ink-secondary">Tim Aktif Dibimbing</dt>
                                <dd class="font-bold tabular-nums text-brand-dark">{{ $activeAdvisedTeamsCount }} tim</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <!-- Pratinjau Direktori Pembimbing (Live) -->
                <section class="rounded-xl border border-border-subtle bg-white p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-ink-secondary">
                            Pratinjau di Direktori
                        </h3>
                        <span class="text-[11px] font-semibold text-brand-primary">Pratinjau Langsung</span>
                    </div>
                    <p class="mt-1 text-[11px] text-ink-secondary">
                        Begini tampilan kartu Anda saat Ketua Tim mencari dosen pembimbing:
                    </p>

                    <div class="mt-3 rounded-xl border border-border-subtle bg-surface-canvas/80 p-3.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-ink-primary">{{ $user->name }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-ink-secondary" x-text="prodi || 'Program studi belum dipilih'"></p>
                            </div>
                            <span
                                :class="isAvailable ? 'bg-emerald-50 text-brand-dark ring-brand-primary/20' : 'bg-slate-100 text-slate-700 ring-slate-300/60'"
                                class="inline-flex shrink-0 items-center rounded-md px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset"
                                x-text="isAvailable ? 'Tersedia' : 'Penuh'"
                            ></span>
                        </div>

                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            <template x-for="(tag, idx) in expertiseTags" :key="idx">
                                <span
                                    class="rounded-md bg-white px-2 py-0.5 text-[11px] font-medium text-ink-primary ring-1 ring-inset ring-border-subtle"
                                    x-text="tag"
                                ></span>
                            </template>
                            <span x-show="expertiseTags.length === 0" x-cloak class="text-[11px] italic text-ink-secondary">
                                Belum ada bidang keahlian diisi
                            </span>
                        </div>
                    </div>
                </section>
            </aside>

            <!-- Right Form Column -->
            <div class="min-w-0 lg:col-span-8">
                <section class="rounded-xl border border-border-subtle bg-white p-5 sm:p-6">
                    <form
                        method="POST"
                        action="{{ route('lecturer.profile.update') }}"
                        @submit="submitting = true"
                        class="space-y-6"
                    >
                        @csrf
                        @method('PUT')

                        <!-- Status Ketersediaan Pembimbingan -->
                        <div>
                            <h2 class="text-sm font-bold text-ink-primary">
                                Status Ketersediaan Pembimbingan <span class="text-red-600">*</span>
                            </h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Tentukan apakah Anda sedang menerima pengajuan pembimbingan tim baru.
                            </p>

                            <div class="mt-3.5 grid gap-3 sm:grid-cols-2">
                                <label
                                    :class="isAvailable ? 'border-brand-primary bg-brand-mint/30' : 'border-border-subtle bg-white hover:border-slate-300'"
                                    class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition-colors"
                                >
                                    <input
                                        type="radio"
                                        name="advising_status"
                                        value="{{ AdvisingStatus::AVAILABLE->value }}"
                                        x-model="advisingStatus"
                                        @checked($selectedStatus === AdvisingStatus::AVAILABLE->value)
                                        class="mt-0.5 h-4 w-4 accent-brand-primary"
                                    >
                                    <div>
                                        <p class="text-xs font-bold text-ink-primary">Bersedia Membimbing</p>
                                        <p class="mt-0.5 text-[11px] leading-snug text-ink-secondary">
                                            Ketua Tim dapat mengirimkan pengajuan pembimbingan baru kepada Anda.
                                        </p>
                                    </div>
                                </label>

                                <label
                                    :class="!isAvailable ? 'border-slate-400 bg-slate-50' : 'border-border-subtle bg-white hover:border-slate-300'"
                                    class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition-colors"
                                >
                                    <input
                                        type="radio"
                                        name="advising_status"
                                        value="{{ AdvisingStatus::FULL->value }}"
                                        x-model="advisingStatus"
                                        @checked($selectedStatus === AdvisingStatus::FULL->value)
                                        class="mt-0.5 h-4 w-4 accent-brand-primary"
                                    >
                                    <div>
                                        <p class="text-xs font-bold text-ink-primary">Penuh</p>
                                        <p class="mt-0.5 text-[11px] leading-snug text-ink-secondary">
                                            Tidak menerima pengajuan baru sementara waktu; tim aktif tetap berjalan normal.
                                        </p>
                                    </div>
                                </label>
                            </div>
                            @error('advising_status')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Informasi Akademik & Keahlian -->
                        <div class="space-y-4 border-t border-border-subtle pt-6">
                            @php
                                $lecturerProdiSelectOptions = $prodiOptions;
                                if ($selectedProdi !== '' && ! in_array($selectedProdi, $lecturerProdiSelectOptions, true)) {
                                    $lecturerProdiSelectOptions[] = $selectedProdi;
                                }
                            @endphp
                            <div>
                                <label for="prodi" class="block text-xs font-semibold text-ink-primary">
                                    Program Studi <span class="text-red-600">*</span>
                                </label>
                                <x-select
                                    id="prodi"
                                    name="prodi"
                                    model="prodi"
                                    :options="$lecturerProdiSelectOptions"
                                    :value="$selectedProdi"
                                    placeholder="Pilih atau cari program studi..."
                                    :searchable="true"
                                    search-placeholder="Cari program studi..."
                                    empty-text="Program studi tidak ditemukan."
                                    :required="true"
                                    :has-error="$errors->has('prodi')"
                                    size="md-compact"
                                    rounded="lg"
                                    class="mt-1.5"
                                />
                                @error('prodi')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label for="expertise" class="text-xs font-semibold text-ink-primary">
                                        Bidang Keahlian / Minat Riset <span class="text-red-600">*</span>
                                    </label>
                                    <span class="text-[11px] tabular-nums text-ink-secondary" x-text="expertise.length + ' / 1000'"></span>
                                </div>
                                <textarea
                                    id="expertise"
                                    name="expertise"
                                    rows="3"
                                    required
                                    maxlength="1000"
                                    x-model="expertise"
                                    placeholder="Contoh: Artificial Intelligence, Computer Vision, Rekayasa Perangkat Lunak, UI/UX Research"
                                    class="mt-1.5 block w-full rounded-lg border {{ $errors->has('expertise') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm leading-relaxed text-ink-primary focus:outline-none focus:ring-2"
                                >{{ $initialExpertise }}</textarea>
                                <p class="mt-1 text-[11px] text-ink-secondary">
                                    Tip: Pisahkan beberapa bidang dengan tanda koma (,) agar tampil rapi sebagai tag pada pratinjau direktori.
                                </p>
                                @error('expertise')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label for="bio" class="text-xs font-semibold text-ink-primary">
                                        Bio Singkat &amp; Pengalaman Membimbing <span class="font-normal text-ink-secondary">(Opsional)</span>
                                    </label>
                                    <span class="text-[11px] tabular-nums text-ink-secondary" x-text="bio.length + ' / 1000'"></span>
                                </div>
                                <textarea
                                    id="bio"
                                    name="bio"
                                    rows="4"
                                    maxlength="1000"
                                    x-model="bio"
                                    placeholder="Tuliskan pengalaman membimbing lomba (GEMASTIK, PKM, LIDM, dsb.) atau preferensi komunikasi bimbingan..."
                                    class="mt-1.5 block w-full rounded-lg border {{ $errors->has('bio') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm leading-relaxed text-ink-primary focus:outline-none focus:ring-2"
                                >{{ $initialBio }}</textarea>
                                @error('bio')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-4">
                            <p class="text-xs text-ink-secondary">Perubahan langsung tampil di Direktori Dosen Pembimbing setelah disimpan.</p>
                            <x-button type="submit" variant="primary" size="md" x-bind:disabled="submitting">
                                <span x-show="!submitting">Simpan Profil Dosen</span>
                                <span x-show="submitting" x-cloak>Menyimpan...</span>
                            </x-button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
@endsection
