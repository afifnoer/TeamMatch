@extends('layouts.app')

@section('title', 'Unggah Kompetisi Baru — TeamMatch')
@section('breadcrumb', 'Kompetisi / Unggah Lomba')

@section('content')
    @php
        $currentType = old('competition_type', '');
        $isStandardType = in_array($currentType, $competitionTypes, true);
        $selectedTypeOption = $currentType === '' ? '' : ($isStandardType ? $currentType : '__custom__');
        $customTypeInitial = $isStandardType ? '' : $currentType;
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">Unggah Kompetisi Baru</h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Bagikan informasi lomba agar mahasiswa dapat segera membentuk dan mencari tim.
                </p>
            </div>

            <x-button :href="route('competitions.index')" variant="secondary" size="sm">
                &larr; Kembali ke Katalog
            </x-button>
        </div>

        <!-- Status Kuota / Auto-Verifikasi -->
        @if ($autoVerified)
            <div class="flex items-center gap-2.5 rounded-2xl border border-brand-light bg-brand-mint/55 px-4 py-3 text-xs font-medium text-brand-dark">
                <span class="font-bold">&#10003;</span>
                <span>Sebagai Dosen/Admin, kompetisi yang Anda unggah otomatis mendapatkan lencana <strong>Terverifikasi</strong>.</span>
            </div>
        @elseif ($remainingQuota !== null)
            <div class="flex items-center justify-between gap-3 rounded-2xl border {{ $remainingQuota > 0 ? 'border-blue-200 bg-blue-50/80 text-blue-800' : 'border-red-200 bg-red-50 text-red-700' }} px-4 py-3 text-xs font-medium">
                <span>
                    @if ($remainingQuota > 0)
                        Sisa kuota unggah kompetisi Anda dalam 24 jam terakhir: <strong class="tabular-nums">{{ $remainingQuota }} / {{ $dailyLimit }}</strong> lomba.
                    @else
                        Batas unggah maksimal {{ $dailyLimit }} kompetisi dalam 24 jam terakhir telah tercapai.
                    @endif
                </span>
            </div>
        @endif

        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <form
                method="POST"
                action="{{ route('competitions.store') }}"
                x-data="{
                    selectedType: @js($selectedTypeOption),
                    customType: @js($customTypeInitial),
                    submitting: false,
                    get competitionTypeValue() {
                        return this.selectedType === '__custom__' ? this.customType : this.selectedType;
                    }
                }"
                @submit="submitting = true"
                class="space-y-5"
            >
                @csrf

                <!-- Nama Lomba + Live Duplicate Suggestion Box -->
                <div>
                    <label for="name" class="block text-xs font-semibold text-ink-primary">
                        Nama Kompetisi <span class="text-red-600">*</span>
                    </label>
                    <p class="mt-0.5 mb-1.5 text-[11px] text-ink-secondary">
                        Ketik minimal 3 huruf untuk mengecek otomatis apakah lomba serupa sudah terdaftar.
                    </p>
                    <x-competition-duplicate-box
                        :value="old('name', '')"
                        :has-error="$errors->has('name')"
                    />
                    @error('name')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Penyelenggara & Kategori -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="organizer" class="block text-xs font-semibold text-ink-primary">
                            Penyelenggara <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="organizer"
                            name="organizer"
                            type="text"
                            value="{{ old('organizer') }}"
                            required
                            placeholder="Contoh: Puspresnas Kemendikbudristek"
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('organizer') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                        >
                        @error('organizer')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="competition_type_select" class="block text-xs font-semibold text-ink-primary">
                            Kategori / Tingkat Lomba <span class="text-red-600">*</span>
                        </label>
                        <input type="hidden" name="competition_type" :value="competitionTypeValue">
                        <select
                            id="competition_type_select"
                            x-model="selectedType"
                            required
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('competition_type') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                        >
                            <option value="">Pilih Kategori</option>
                            @foreach ($competitionTypes as $typeOption)
                                <option value="{{ $typeOption }}">{{ $typeOption }}</option>
                            @endforeach
                            <option value="__custom__">Lainnya (tulis manual)...</option>
                        </select>
                        <div x-show="selectedType === '__custom__'" x-cloak class="mt-2">
                            <input
                                type="text"
                                x-model="customType"
                                :required="selectedType === '__custom__'"
                                placeholder="Masukkan kategori lomba"
                                class="block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                            >
                        </div>
                        @error('competition_type')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Batas Akhir Pendaftaran (WIB) & Lokasi -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="registration_end" class="block text-xs font-semibold text-ink-primary">
                            Batas Akhir Pendaftaran (WIB) <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="registration_end"
                            name="registration_end"
                            type="datetime-local"
                            value="{{ old('registration_end') }}"
                            required
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('registration_end') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm tabular-nums text-ink-primary focus:outline-none focus:ring-2"
                        >
                        <p class="mt-1 text-[11px] text-ink-secondary">
                            Masukkan waktu dalam WIB (Asia/Jakarta); sistem otomatis menutup lomba saat melewati batas ini.
                        </p>
                        @error('registration_end')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="location" class="block text-xs font-semibold text-ink-primary">
                            Lokasi / Format Pelaksanaan <span class="font-normal text-ink-secondary">(Opsional)</span>
                        </label>
                        <input
                            id="location"
                            name="location"
                            type="text"
                            value="{{ old('location') }}"
                            placeholder="Contoh: Online & Final Luring Jakarta"
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('location') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                        >
                        @error('location')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Guide URL -->
                <div>
                    <label for="guide_url" class="block text-xs font-semibold text-ink-primary">
                        Tautan Panduan Resmi / Website Lomba <span class="font-normal text-ink-secondary">(Opsional)</span>
                    </label>
                    <input
                        id="guide_url"
                        name="guide_url"
                        type="url"
                        value="{{ old('guide_url') }}"
                        placeholder="https://contoh-lomba.ac.id/panduan-2026"
                        class="mt-1.5 block w-full rounded-xl border {{ $errors->has('guide_url') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                    >
                    @error('guide_url')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Deskripsi -->
                <div>
                    <label for="description" class="block text-xs font-semibold text-ink-primary">
                        Deskripsi Singkat &amp; Ketentuan Lomba <span class="text-red-600">*</span>
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="5"
                        required
                        placeholder="Jelaskan cabang lomba, tema utama, syarat peserta, atau hal penting yang perlu diketahui calon tim..."
                        class="mt-1.5 block w-full rounded-xl border {{ $errors->has('description') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-border-subtle pt-4">
                    <x-button :href="route('competitions.index')" variant="secondary" size="md">
                        Batal
                    </x-button>
                    <x-button
                        type="submit"
                        variant="primary"
                        size="md"
                        x-bind:disabled="submitting"
                        :disabled="$remainingQuota === 0"
                    >
                        <span x-show="!submitting">Simpan &amp; Publikasikan Lomba</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </div>
            </form>
        </section>
    </div>
@endsection
