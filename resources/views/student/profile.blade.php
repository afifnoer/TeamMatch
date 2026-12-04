@extends('layouts.app')

@section('title', 'Profil Saya — TeamMatch')
@section('breadcrumb', 'Profil Saya')

@section('content')
    @php
        $currentProdi = old('prodi', $profile?->prodi ?? '');
        $isStandardProdi = in_array($currentProdi, $prodiOptions, true);
        $selectedProdiOption = $currentProdi === '' ? '' : ($isStandardProdi ? $currentProdi : '__custom__');
        $customProdiInitial = $isStandardProdi ? '' : $currentProdi;

        $currentAvailabilityStatus = old(
            'availability_status',
            $profile?->availability_status?->value ?? 'AVAILABLE'
        );

        // Siapkan state skills (prioritaskan old() saat terjadi error validasi)
        $oldSkills = old('skills');
        $initialSkillLevels = $userSkillLevels;
        if (is_array($oldSkills)) {
            $initialSkillLevels = [];
            foreach ($oldSkills as $entry) {
                if (is_array($entry) && ! empty($entry['skill_id'])) {
                    $initialSkillLevels[(int) $entry['skill_id']] = (string) ($entry['level'] ?? 'INTERMEDIATE');
                }
            }
        }

        // Siapkan state interests
        $oldInterests = old('interest_ids');
        $initialInterestIds = is_array($oldInterests)
            ? array_map('intval', $oldInterests)
            : $selectedInterestIds;

        // Siapkan state availabilities
        $oldAvailabilities = old('availabilities');
        $initialAvailabilities = is_array($oldAvailabilities)
            ? array_values($oldAvailabilities)
            : $availabilities;

        $avatarUrl = $profile?->photo
            ? route('avatars.show', $user).'?v='.($profile->updated_at?->timestamp ?? time())
            : null;

        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $statusLabels = [
            'AVAILABLE' => [
                'title' => 'Tersedia',
                'desc' => 'Siap direkomendasikan dan menerima undangan tim baru.',
            ],
            'LIMITED' => [
                'title' => 'Terbatas',
                'desc' => 'Tetap terbuka untuk tim tertentu dengan jadwal terbatas.',
            ],
            'NOT_AVAILABLE' => [
                'title' => 'Tidak Tersedia',
                'desc' => 'Disembunyikan dari rekomendasi kandidat tim (Mode B).',
            ],
        ];

        $skillLevelLabels = [
            'BEGINNER' => 'Pemula',
            'INTERMEDIATE' => 'Menengah',
            'ADVANCED' => 'Mahir',
        ];
    @endphp

    <div class="space-y-6">
        <!-- 1. Meteran Kelengkapan Profil (SRS §4.1, DESIGN §5.3) -->
        <section class="rounded-2xl border {{ $completion['is_completed'] ? 'border-brand-light bg-gradient-to-r from-brand-mint/70 to-white' : 'border-amber-200 bg-gradient-to-r from-amber-50 to-white' }} p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($completion['is_completed'])
                            <x-badge variant="success">Profil Siap Tanding</x-badge>
                        @else
                            <x-badge variant="warning">Belum Memenuhi Ambang {{ $completion['min_required'] }}%</x-badge>
                        @endif
                        <span class="text-xs font-semibold text-ink-secondary">
                            Target minimum: {{ $completion['min_required'] }}%
                        </span>
                    </div>
                    <h1 class="mt-2 text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">
                        Kelengkapan Profil Anda:
                        <span class="tabular-nums {{ $completion['is_completed'] ? 'text-brand-primary' : 'text-amber-600' }}">
                            {{ $completion['percentage'] }}%
                        </span>
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        @if ($completion['is_completed'])
                            Profil Anda sudah memenuhi syarat untuk membentuk tim, melamar posisi, dan muncul di mesin rekomendasi.
                        @else
                            Lengkapi komponen yang belum terisi di bawah agar Anda dapat membuat tim dan melamar kompetisi.
                        @endif
                    </p>
                </div>

                <div class="w-full sm:w-56">
                    <div class="flex items-center justify-between text-xs font-semibold text-ink-secondary">
                        <span>Progres</span>
                        <span class="tabular-nums text-ink-primary">{{ $completion['percentage'] }}/100%</span>
                    </div>
                    <div class="mt-1.5 h-3 w-full overflow-hidden rounded-full bg-white/90 ring-1 ring-border-subtle">
                        <div
                            class="h-full rounded-full transition-all duration-300 {{ $completion['is_completed'] ? 'bg-brand-primary' : 'bg-amber-500' }}"
                            style="width: {{ $completion['percentage'] }}%"
                        ></div>
                    </div>
                </div>
            </div>

            <!-- Checklist 8 Komponen Kelengkapan -->
            <div class="mt-5 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($completion['items'] as $item)
                    <div class="flex items-start gap-2.5 rounded-xl border {{ $item['completed'] ? 'border-brand-light/80 bg-white/90' : 'border-border-subtle bg-white/80' }} px-3 py-2.5">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $item['completed'] ? 'bg-brand-mint text-brand-dark' : 'bg-amber-100 text-amber-700' }}">
                            @if ($item['completed'])
                                &#10003;
                            @else
                                !
                            @endif
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-ink-primary">{{ $item['label'] }}</p>
                            <p class="mt-0.5 text-[11px] tabular-nums {{ $item['completed'] ? 'text-brand-dark' : 'text-ink-secondary' }}">
                                {{ $item['earned'] }}% / {{ $item['weight'] }}%
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 2. Foto Profil Aman (SR-08, DEC-04) -->
        <section
            x-data="{
                previewUrl: @js($avatarUrl),
                fileName: '',
                submitting: false,
                onFileChange(event) {
                    const file = event.target.files[0];
                    if (!file) return;
                    this.fileName = file.name;
                    this.previewUrl = URL.createObjectURL(file);
                }
            }"
            class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs"
        >
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div class="relative h-20 w-20 shrink-0 overflow-hidden rounded-2xl border border-border-subtle bg-brand-mint">
                        <template x-if="previewUrl">
                            <img :src="previewUrl" alt="Foto profil {{ $user->name }}" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!previewUrl">
                            <div class="flex h-full w-full items-center justify-center text-xl font-extrabold text-brand-dark">
                                {{ $initials }}
                            </div>
                        </template>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-ink-primary">Foto Profil</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">
                            Format JPG, PNG, atau WebP (maks. 2 MB). Disimpan aman pada penyimpanan privat.
                        </p>
                        <p x-show="fileName" x-cloak class="mt-1 text-xs font-medium text-brand-dark" x-text="'File dipilih: ' + fileName"></p>
                        @error('photo')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <form
                        method="POST"
                        action="{{ route('student.profile.photo.store') }}"
                        enctype="multipart/form-data"
                        @submit="submitting = true"
                        class="flex flex-wrap items-center gap-2.5"
                    >
                        @csrf
                        <label class="inline-flex cursor-pointer items-center justify-center rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-xs font-semibold text-ink-primary transition hover:bg-surface-canvas focus-within:ring-2 focus-within:ring-brand-primary">
                            <span>Pilih Foto</span>
                            <input
                                type="file"
                                name="photo"
                                accept="image/jpeg,image/png,image/webp"
                                @change="onFileChange($event)"
                                class="sr-only"
                            >
                        </label>
                        <x-button type="submit" variant="primary" size="sm" x-bind:disabled="submitting">
                            <span x-show="!submitting">Unggah Foto</span>
                            <span x-show="submitting" x-cloak>Mengunggah...</span>
                        </x-button>
                    </form>

                    @if ($profile?->photo)
                        <x-button
                            type="button"
                            variant="danger"
                            size="sm"
                            @click="$dispatch('open-modal', 'delete-profile-photo')"
                        >
                            Hapus Foto
                        </x-button>
                    @endif
                </div>
            </div>

            @if ($profile?->photo)
                <x-confirm-modal
                    name="delete-profile-photo"
                    title="Hapus Foto Profil?"
                    message="Foto profil Anda akan dihapus permanen dari penyimpanan privat dan diganti dengan inisial nama."
                >
                    <form method="POST" action="{{ route('student.profile.photo.destroy') }}">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger" size="sm">
                            Ya, Hapus Foto
                        </x-button>
                    </form>
                </x-confirm-modal>
            @endif
        </section>

        <!-- 3. Form Data Diri, Ketersediaan, Pengalaman & Portofolio -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="mb-5 border-b border-border-subtle pb-4">
                <h2 class="text-base font-bold text-ink-primary">Data Diri &amp; Status Ketersediaan</h2>
                <p class="mt-0.5 text-xs text-ink-secondary">
                    Informasi akademik, ketersediaan diskusi, pengalaman, dan tautan portofolio untuk penilaian rekomendasi.
                </p>
            </div>

            <form
                method="POST"
                action="{{ route('student.profile.update') }}"
                x-data="{
                    selectedProdi: @js($selectedProdiOption),
                    customProdi: @js($customProdiInitial),
                    submitting: false,
                    get prodiValue() {
                        return this.selectedProdi === '__custom__' ? this.customProdi : this.selectedProdi;
                    }
                }"
                @submit="submitting = true"
                class="space-y-5"
            >
                @csrf
                @method('PUT')

                <!-- Read-only NIM & Email -->
                <div class="grid gap-4 rounded-xl border border-border-subtle bg-surface-canvas p-4 sm:grid-cols-2">
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-ink-secondary">NIM</span>
                        <span class="mt-1 block text-sm font-bold tabular-nums text-ink-primary">{{ $profile?->nim ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-ink-secondary">Email Akun</span>
                        <span class="mt-1 block truncate text-sm font-bold text-ink-primary">{{ $user->email }}</span>
                    </div>
                </div>

                <!-- Nama, Prodi, Semester -->
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="name" class="block text-xs font-semibold text-ink-primary">Nama Lengkap</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $user->name) }}"
                            required
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('name') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                        >
                        @error('name')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="prodi_select" class="block text-xs font-semibold text-ink-primary">Program Studi</label>
                        <input type="hidden" name="prodi" :value="prodiValue">
                        <select
                            id="prodi_select"
                            x-model="selectedProdi"
                            required
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('prodi') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                        >
                            <option value="">Pilih Program Studi</option>
                            @foreach ($prodiOptions as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                            <option value="__custom__">Lainnya (tulis manual)...</option>
                        </select>
                        <div x-show="selectedProdi === '__custom__'" x-cloak class="mt-2">
                            <input
                                type="text"
                                x-model="customProdi"
                                :required="selectedProdi === '__custom__'"
                                placeholder="Masukkan nama program studi"
                                class="block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                            >
                        </div>
                        @error('prodi')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="semester" class="block text-xs font-semibold text-ink-primary">Semester Aktif (1–14)</label>
                        <input
                            id="semester"
                            name="semester"
                            type="number"
                            min="1"
                            max="14"
                            value="{{ old('semester', $profile?->semester) }}"
                            placeholder="Contoh: 5"
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('semester') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm tabular-nums text-ink-primary focus:outline-none focus:ring-2"
                        >
                        @error('semester')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Status Ketersediaan -->
                <div>
                    <span class="block text-xs font-semibold text-ink-primary">Status Ketersediaan</span>
                    <div class="mt-2 grid gap-3 sm:grid-cols-3">
                        @foreach ($availabilityStatuses as $statusCase)
                            @php
                                $meta = $statusLabels[$statusCase->value] ?? ['title' => $statusCase->value, 'desc' => ''];
                            @endphp
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border-subtle p-3.5 transition hover:border-brand-primary/50 has-[:checked]:border-brand-primary has-[:checked]:bg-brand-mint/40">
                                <input
                                    type="radio"
                                    name="availability_status"
                                    value="{{ $statusCase->value }}"
                                    @checked($currentAvailabilityStatus === $statusCase->value)
                                    class="mt-0.5 h-4 w-4 border-border-subtle text-brand-primary focus:ring-brand-primary"
                                >
                                <span>
                                    <span class="block text-xs font-bold text-ink-primary">{{ $meta['title'] }}</span>
                                    <span class="mt-0.5 block text-[11px] leading-snug text-ink-secondary">{{ $meta['desc'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('availability_status')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Keterangan Ketersediaan -->
                <div>
                    <label for="availability_description" class="block text-xs font-semibold text-ink-primary">
                        Keterangan Ketersediaan <span class="font-normal text-ink-secondary">(Opsional)</span>
                    </label>
                    <input
                        id="availability_description"
                        name="availability_description"
                        type="text"
                        value="{{ old('availability_description', $profile?->availability_description) }}"
                        placeholder="Contoh: Fleksibel malam hari setelah pukul 19:00 WIB dan akhir pekan"
                        class="mt-1.5 block w-full rounded-xl border {{ $errors->has('availability_description') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                    >
                    @error('availability_description')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Bio & Pengalaman -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="bio" class="block text-xs font-semibold text-ink-primary">Bio Singkat</label>
                        <textarea
                            id="bio"
                            name="bio"
                            rows="4"
                            placeholder="Ceritakan minat utama dan gaya kolaborasi Anda..."
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('bio') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                        >{{ old('bio', $profile?->bio) }}</textarea>
                        @error('bio')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="experience" class="block text-xs font-semibold text-ink-primary">Pengalaman Lomba / Proyek</label>
                        <textarea
                            id="experience"
                            name="experience"
                            rows="4"
                            placeholder="Contoh: Finalis GEMASTIK 2025, membangun aplikasi web kampus..."
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('experience') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                        >{{ old('experience', $profile?->experience) }}</textarea>
                        @error('experience')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Portofolio URL -->
                <div>
                    <label for="portfolio_url" class="block text-xs font-semibold text-ink-primary">Tautan Portofolio (HTTP/HTTPS)</label>
                    <input
                        id="portfolio_url"
                        name="portfolio_url"
                        type="url"
                        value="{{ old('portfolio_url', $profile?->portfolio_url) }}"
                        placeholder="https://github.com/username atau https://linkedin.com/in/username"
                        class="mt-1.5 block w-full rounded-xl border {{ $errors->has('portfolio_url') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2"
                    >
                    @error('portfolio_url')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end border-t border-border-subtle pt-4">
                    <x-button type="submit" variant="primary" size="md" x-bind:disabled="submitting">
                        <span x-show="!submitting">Simpan Data Diri</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </div>
            </form>
        </section>

        <!-- 4. Keahlian (Skills + Level) -->
        <section
            x-data="{
                selectedLevels: @js($initialSkillLevels),
                submitting: false,
                isSelected(id) {
                    return Object.prototype.hasOwnProperty.call(this.selectedLevels, String(id));
                },
                toggleSkill(id) {
                    const key = String(id);
                    if (this.isSelected(key)) {
                        delete this.selectedLevels[key];
                    } else {
                        this.selectedLevels[key] = 'INTERMEDIATE';
                    }
                    this.selectedLevels = { ...this.selectedLevels };
                },
                selectedEntries() {
                    return Object.entries(this.selectedLevels).map(([skill_id, level]) => ({ skill_id, level }));
                }
            }"
            class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs"
        >
            <div class="mb-5 flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle pb-4">
                <div>
                    <h2 class="text-base font-bold text-ink-primary">Keahlian (Skills)</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">
                        Pilih keahlian yang Anda kuasai beserta tingkat kemahirannya (bobot 25% kelengkapan &amp; 40% rekomendasi).
                    </p>
                </div>
                <x-badge variant="success">
                    <span x-text="selectedEntries().length"></span> Dipilih
                </x-badge>
            </div>

            @if ($errors->has('skills') || $errors->has('skills.*'))
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                    {{ $errors->first('skills') ?: $errors->first('skills.*') }}
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('student.profile.skills.sync') }}"
                @submit="submitting = true"
                class="space-y-5"
            >
                @csrf
                @method('PUT')

                <!-- Hidden inputs dinamis hanya untuk skill terpilih -->
                <template x-for="(entry, index) in selectedEntries()" :key="entry.skill_id">
                    <div>
                        <input type="hidden" :name="`skills[${index}][skill_id]`" :value="entry.skill_id">
                        <input type="hidden" :name="`skills[${index}][level]`" :value="entry.level">
                    </div>
                </template>

                @if ($skillsByCategory->isEmpty())
                    <x-empty-state
                        title="Belum ada master keahlian"
                        description="Data master keahlian belum tersedia. Hubungi admin platform."
                    />
                @else
                    <div class="space-y-5">
                        @foreach ($skillsByCategory as $category => $categorySkills)
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-ink-secondary">{{ $category }}</h3>
                                <div class="mt-2.5 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($categorySkills as $skill)
                                        <div
                                            :class="isSelected({{ $skill->id }}) ? 'border-brand-primary bg-brand-mint/35' : 'border-border-subtle bg-white hover:border-slate-300'"
                                            class="flex items-center justify-between gap-2 rounded-xl border px-3 py-2.5 transition"
                                        >
                                            <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-2.5">
                                                <input
                                                    type="checkbox"
                                                    :checked="isSelected({{ $skill->id }})"
                                                    @change="toggleSkill({{ $skill->id }})"
                                                    class="h-4 w-4 shrink-0 rounded border-border-subtle text-brand-primary focus:ring-brand-primary"
                                                >
                                                <span class="truncate text-xs font-semibold text-ink-primary">{{ $skill->name }}</span>
                                            </label>

                                            <select
                                                x-show="isSelected({{ $skill->id }})"
                                                x-cloak
                                                x-model="selectedLevels['{{ $skill->id }}']"
                                                aria-label="Tingkat kemahiran {{ $skill->name }}"
                                                class="rounded-lg border border-border-subtle bg-white px-2 py-1 text-[11px] font-semibold text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary"
                                            >
                                                @foreach ($skillLevels as $level)
                                                    <option value="{{ $level->value }}">
                                                        {{ $skillLevelLabels[$level->value] ?? $level->value }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="flex justify-end border-t border-border-subtle pt-4">
                    <x-button type="submit" variant="primary" size="md" x-bind:disabled="submitting">
                        <span x-show="!submitting">Simpan Keahlian</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </div>
            </form>
        </section>

        <!-- 5. Bidang Minat (Interests) -->
        <section
            x-data="{
                selectedIds: @js($initialInterestIds),
                submitting: false,
                isSelected(id) {
                    return this.selectedIds.includes(Number(id));
                },
                toggle(id) {
                    const numericId = Number(id);
                    if (this.isSelected(numericId)) {
                        this.selectedIds = this.selectedIds.filter(item => item !== numericId);
                    } else {
                        this.selectedIds = [...this.selectedIds, numericId];
                    }
                }
            }"
            class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs"
        >
            <div class="mb-5 flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle pb-4">
                <div>
                    <h2 class="text-base font-bold text-ink-primary">Bidang Minat (Interests)</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">
                        Pilih topik kompetisi yang paling Anda minati (bobot 20% kelengkapan &amp; 25% rekomendasi).
                    </p>
                </div>
                <x-badge variant="success">
                    <span x-text="selectedIds.length"></span> Dipilih
                </x-badge>
            </div>

            @if ($errors->has('interest_ids') || $errors->has('interest_ids.*'))
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                    {{ $errors->first('interest_ids') ?: $errors->first('interest_ids.*') }}
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('student.profile.interests.sync') }}"
                @submit="submitting = true"
                class="space-y-5"
            >
                @csrf
                @method('PUT')

                @if ($interests->isEmpty())
                    <x-empty-state
                        title="Belum ada master minat"
                        description="Data master bidang minat belum tersedia. Hubungi admin platform."
                    />
                @else
                    <div class="flex flex-wrap gap-2.5">
                        @foreach ($interests as $interest)
                            <label
                                :class="isSelected({{ $interest->id }}) ? 'border-brand-primary bg-brand-mint text-brand-dark shadow-2xs' : 'border-border-subtle bg-white text-ink-secondary hover:border-slate-300 hover:text-ink-primary'"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold transition"
                            >
                                <input
                                    type="checkbox"
                                    name="interest_ids[]"
                                    value="{{ $interest->id }}"
                                    :checked="isSelected({{ $interest->id }})"
                                    @change="toggle({{ $interest->id }})"
                                    class="sr-only"
                                >
                                <span x-show="isSelected({{ $interest->id }})" x-cloak class="text-brand-primary">&#10003;</span>
                                <span>{{ $interest->name }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif

                <div class="flex justify-end border-t border-border-subtle pt-4">
                    <x-button type="submit" variant="primary" size="md" x-bind:disabled="submitting">
                        <span x-show="!submitting">Simpan Bidang Minat</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </div>
            </form>
        </section>

        <!-- 6. Jadwal Ketersediaan Anti-Overlap -->
        <section
            x-data="{
                slots: @js(count($initialAvailabilities) > 0 ? $initialAvailabilities : []),
                submitting: false,
                addSlot() {
                    this.slots.push({ day: 'MONDAY', start_time: '19:00', end_time: '21:00' });
                },
                removeSlot(index) {
                    this.slots.splice(index, 1);
                }
            }"
            class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs"
        >
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle pb-4">
                <div>
                    <h2 class="text-base font-bold text-ink-primary">Jadwal Ketersediaan Diskusi (WIB)</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">
                        Tentukan hari dan rentang jam luang Anda. Jam pada hari yang sama tidak boleh saling tumpang tindih.
                    </p>
                </div>
                <x-button type="button" variant="outline" size="sm" @click="addSlot()">
                    + Tambah Slot Jadwal
                </x-button>
            </div>

            @error('availabilities')
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                    {{ $message }}
                </div>
            @enderror

            @if ($errors->has('availabilities.*'))
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                    {{ $errors->first('availabilities.*') }}
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('student.profile.availabilities.sync') }}"
                @submit="submitting = true"
                class="space-y-4"
            >
                @csrf
                @method('PUT')

                <template x-if="slots.length === 0">
                    <div class="rounded-xl border border-dashed border-border-subtle bg-surface-canvas p-6 text-center">
                        <p class="text-sm font-semibold text-ink-primary">Belum ada slot jadwal ditambahkan</p>
                        <p class="mt-1 text-xs text-ink-secondary">
                            Klik <strong>+ Tambah Slot Jadwal</strong> untuk menambah waktu luang diskusi tim Anda (+10% kelengkapan profil).
                        </p>
                    </div>
                </template>

                <div class="space-y-3" x-show="slots.length > 0" x-cloak>
                    <template x-for="(slot, index) in slots" :key="index">
                        <div class="grid gap-3 rounded-xl border border-border-subtle bg-surface-canvas/70 p-3.5 sm:grid-cols-12 sm:items-end">
                            <div class="sm:col-span-4">
                                <label :for="`slot-day-${index}`" class="block text-[11px] font-semibold text-ink-secondary">Hari</label>
                                <select
                                    :id="`slot-day-${index}`"
                                    :name="`availabilities[${index}][day]`"
                                    x-model="slot.day"
                                    required
                                    class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                >
                                    @foreach ($daysOfWeek as $day)
                                        <option value="{{ $day->value }}">{{ $day->label() }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="sm:col-span-3">
                                <label :for="`slot-start-${index}`" class="block text-[11px] font-semibold text-ink-secondary">Jam Mulai</label>
                                <input
                                    :id="`slot-start-${index}`"
                                    type="time"
                                    :name="`availabilities[${index}][start_time]`"
                                    x-model="slot.start_time"
                                    required
                                    class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                >
                            </div>

                            <div class="sm:col-span-3">
                                <label :for="`slot-end-${index}`" class="block text-[11px] font-semibold text-ink-secondary">Jam Selesai</label>
                                <input
                                    :id="`slot-end-${index}`"
                                    type="time"
                                    :name="`availabilities[${index}][end_time]`"
                                    x-model="slot.end_time"
                                    required
                                    class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                >
                            </div>

                            <div class="sm:col-span-2 sm:text-right">
                                <x-button type="button" variant="danger" size="sm" @click="removeSlot(index)" class="w-full sm:w-auto">
                                    Hapus
                                </x-button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end border-t border-border-subtle pt-4">
                    <x-button type="submit" variant="primary" size="md" x-bind:disabled="submitting">
                        <span x-show="!submitting">Simpan Jadwal</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </div>
            </form>
        </section>
    </div>
@endsection
