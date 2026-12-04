@extends('layouts.app')

@section('title', 'Edit Kompetisi — TeamMatch')
@section('breadcrumb', 'Kompetisi / Edit Lomba')

@section('content')
    @php
        use App\Support\DateTimeHelper;

        $currentType = old('competition_type', $competition->competition_type);
        $isStandardType = in_array($currentType, $competitionTypes, true);
        $selectedTypeOption = $currentType === '' ? '' : ($isStandardType ? $currentType : '__custom__');
        $customTypeInitial = $isStandardType ? '' : $currentType;

        $registrationEndInput = old(
            'registration_end',
            DateTimeHelper::formatForInput($competition->registration_end)
        );
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">Edit Kompetisi</h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Perbarui informasi lomba <strong>{{ $competition->name }}</strong>.
                </p>
            </div>

            <x-button :href="route('competitions.show', $competition)" variant="secondary" size="sm">
                &larr; Kembali ke Detail Lomba
            </x-button>
        </div>

        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <form
                method="POST"
                action="{{ route('competitions.update', $competition) }}"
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
                @method('PUT')

                <div>
                    <label for="name" class="block text-xs font-semibold text-ink-primary">
                        Nama Kompetisi <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $competition->name) }}"
                        required
                        class="mt-1.5 block w-full rounded-xl border {{ $errors->has('name') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                    >
                    @error('name')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="organizer" class="block text-xs font-semibold text-ink-primary">
                            Penyelenggara <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="organizer"
                            name="organizer"
                            type="text"
                            value="{{ old('organizer', $competition->organizer) }}"
                            required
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

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="registration_end" class="block text-xs font-semibold text-ink-primary">
                            Batas Akhir Pendaftaran (WIB) <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="registration_end"
                            name="registration_end"
                            type="datetime-local"
                            value="{{ $registrationEndInput }}"
                            required
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('registration_end') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm tabular-nums text-ink-primary focus:outline-none focus:ring-2"
                        >
                        @error('registration_end')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="location" class="block text-xs font-semibold text-ink-primary">
                            Lokasi / Format Pelaksanaan
                        </label>
                        <input
                            id="location"
                            name="location"
                            type="text"
                            value="{{ old('location', $competition->location) }}"
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('location') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                        >
                        @error('location')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="guide_url" class="block text-xs font-semibold text-ink-primary">
                        Tautan Panduan Resmi / Website Lomba
                    </label>
                    <input
                        id="guide_url"
                        name="guide_url"
                        type="url"
                        value="{{ old('guide_url', $competition->guide_url) }}"
                        class="mt-1.5 block w-full rounded-xl border {{ $errors->has('guide_url') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                    >
                    @error('guide_url')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-ink-primary">
                        Deskripsi Singkat &amp; Ketentuan Lomba <span class="text-red-600">*</span>
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="5"
                        required
                        class="mt-1.5 block w-full rounded-xl border {{ $errors->has('description') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                    >{{ old('description', $competition->description) }}</textarea>
                    @error('description')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-border-subtle pt-4">
                    <x-button :href="route('competitions.show', $competition)" variant="secondary" size="md">
                        Batal
                    </x-button>
                    <x-button type="submit" variant="primary" size="md" x-bind:disabled="submitting">
                        <span x-show="!submitting">Simpan Perubahan</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </div>
            </form>
        </section>
    </div>
@endsection
