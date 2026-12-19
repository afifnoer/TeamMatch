@extends('layouts.app')

@section('title', 'Profil Dosen — TeamMatch')
@section('breadcrumb', 'Profil Dosen Pembimbing')

@section('content')
    @php
        use App\Enums\AdvisingStatus;

        $selectedStatus = old('advising_status', $profile?->advising_status?->value ?? AdvisingStatus::AVAILABLE->value);
        $selectedProdi = old('prodi', $profile?->prodi ?? '');
    @endphp

    <div class="space-y-6">
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        Profil Dosen Pembimbing
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Informasi ini tampil pada Direktori Dosen Pembimbing agar Ketua Tim dapat memilih pembimbing yang sesuai bidang lomba.
                    </p>
                </div>
                <div class="rounded-xl border border-brand-light bg-brand-mint/40 px-4 py-2.5 text-xs">
                    <span class="text-brand-dark/80">Tim aktif dibimbing:</span>
                    <strong class="ml-1 tabular-nums text-brand-dark">{{ $activeAdvisedTeamsCount }} tim</strong>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <form method="POST" action="{{ route('lecturer.profile.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <!-- Identitas Akun (Read-only) -->
                <div class="grid gap-4 rounded-xl border border-border-subtle bg-surface-canvas/70 p-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold text-ink-secondary">Nama Lengkap</p>
                        <p class="mt-0.5 text-sm font-bold text-ink-primary">{{ $user->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-ink-secondary">Email Institusi</p>
                        <p class="mt-0.5 text-sm font-medium text-ink-primary">{{ $user->email }}</p>
                    </div>
                </div>

                <!-- Status Ketersediaan -->
                <div>
                    <span class="block text-xs font-semibold text-ink-primary">
                        Status Ketersediaan Pembimbingan <span class="text-red-600">*</span>
                    </span>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $selectedStatus === AdvisingStatus::AVAILABLE->value ? 'border-brand-primary bg-brand-mint/30' : 'border-border-subtle bg-white hover:bg-surface-canvas' }}">
                            <input
                                type="radio"
                                name="advising_status"
                                value="{{ AdvisingStatus::AVAILABLE->value }}"
                                @checked($selectedStatus === AdvisingStatus::AVAILABLE->value)
                                class="mt-0.5 h-4 w-4 accent-brand-primary"
                            >
                            <div>
                                <p class="text-sm font-bold text-ink-primary">Bersedia Membimbing (AVAILABLE)</p>
                                <p class="mt-0.5 text-xs text-ink-secondary">Ketua Tim dapat mengirimkan pengajuan pembimbingan baru kepada Anda.</p>
                            </div>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $selectedStatus === AdvisingStatus::FULL->value ? 'border-slate-400 bg-slate-50' : 'border-border-subtle bg-white hover:bg-surface-canvas' }}">
                            <input
                                type="radio"
                                name="advising_status"
                                value="{{ AdvisingStatus::FULL->value }}"
                                @checked($selectedStatus === AdvisingStatus::FULL->value)
                                class="mt-0.5 h-4 w-4 accent-brand-primary"
                            >
                            <div>
                                <p class="text-sm font-bold text-ink-primary">Penuh (FULL)</p>
                                <p class="mt-0.5 text-xs text-ink-secondary">Tidak menerima pengajuan baru sementara waktu; tim aktif tetap berjalan normal.</p>
                            </div>
                        </label>
                    </div>
                    @error('advising_status')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Program Studi -->
                <div>
                    <label for="prodi" class="block text-xs font-semibold text-ink-primary">
                        Program Studi <span class="text-red-600">*</span>
                    </label>
                    <select
                        id="prodi"
                        name="prodi"
                        required
                        class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                        <option value="">-- Pilih Program Studi --</option>
                        @foreach ($prodiOptions as $option)
                            <option value="{{ $option }}" @selected($selectedProdi === $option)>{{ $option }}</option>
                        @endforeach
                        @if ($selectedProdi !== '' && ! in_array($selectedProdi, $prodiOptions, true))
                            <option value="{{ $selectedProdi }}" selected>{{ $selectedProdi }}</option>
                        @endif
                    </select>
                    @error('prodi')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Bidang Keahlian / Minat Riset -->
                <div>
                    <label for="expertise" class="block text-xs font-semibold text-ink-primary">
                        Bidang Keahlian / Minat Riset <span class="text-red-600">*</span>
                    </label>
                    <textarea
                        id="expertise"
                        name="expertise"
                        rows="3"
                        required
                        maxlength="1000"
                        placeholder="Contoh: Artificial Intelligence, Computer Vision, Rekayasa Perangkat Lunak, UI/UX Research"
                        class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >{{ old('expertise', $profile?->expertise ?? '') }}</textarea>
                    @error('expertise')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Bio Singkat -->
                <div>
                    <label for="bio" class="block text-xs font-semibold text-ink-primary">
                        Bio Singkat &amp; Pengalaman Membimbing (Opsional)
                    </label>
                    <textarea
                        id="bio"
                        name="bio"
                        rows="4"
                        maxlength="1000"
                        placeholder="Tuliskan pengalaman membimbing lomba (GEMASTIK, PKM, LIDM, dsb.) atau preferensi komunikasi bimbingan..."
                        class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >{{ old('bio', $profile?->bio ?? '') }}</textarea>
                    @error('bio')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end border-t border-border-subtle pt-4">
                    <x-button type="submit" variant="primary">Simpan Profil Dosen</x-button>
                </div>
            </form>
        </section>
    </div>
@endsection
