@extends('layouts.app')

@section('title', 'Data Master — Panel Admin — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Data Master'],
    ]" />
@endsection

@section('content')
    <div class="space-y-6">
        <!-- Clean Page Header -->
        <header class="border-b border-border-subtle pb-5">
            <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                Data Master Platform
            </h1>
            <p class="mt-1 text-sm text-ink-secondary">
                Kelola daftar standar Keahlian (Skills) dan Minat (Interests) yang dipakai profil mahasiswa, posisi tim, dan mesin rekomendasi.
            </p>
        </header>

        <!-- Unified Tabs + Inline Create + Data Table -->
        <section class="overflow-hidden rounded-xl border border-border-subtle bg-white">
            <!-- Underline Tabs -->
            <div class="flex items-center gap-1 border-b border-border-subtle px-5" role="tablist" aria-label="Kategori data master">
                <a
                    href="{{ route('admin.master.index', ['tab' => 'skills']) }}"
                    role="tab"
                    aria-selected="{{ $tab === 'skills' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 border-b-2 px-3 py-3 text-xs font-semibold transition-colors {{ $tab === 'skills' ? 'border-brand-primary text-brand-dark' : 'border-transparent text-ink-secondary hover:text-ink-primary' }}"
                >
                    <span>Keahlian (Skills)</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none tabular-nums {{ $tab === 'skills' ? 'bg-brand-mint text-brand-dark' : 'bg-slate-100 text-slate-600' }}">
                        {{ $skills->count() }}
                    </span>
                </a>
                <a
                    href="{{ route('admin.master.index', ['tab' => 'interests']) }}"
                    role="tab"
                    aria-selected="{{ $tab === 'interests' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 border-b-2 px-3 py-3 text-xs font-semibold transition-colors {{ $tab === 'interests' ? 'border-brand-primary text-brand-dark' : 'border-transparent text-ink-secondary hover:text-ink-primary' }}"
                >
                    <span>Minat (Interests)</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none tabular-nums {{ $tab === 'interests' ? 'bg-brand-mint text-brand-dark' : 'bg-slate-100 text-slate-600' }}">
                        {{ $interests->count() }}
                    </span>
                </a>
            </div>

            @if ($tab === 'skills')
                <!-- Integrated Add Skill Bar -->
                <form method="POST" action="{{ route('admin.master.skills.store') }}" class="border-b border-border-subtle bg-slate-50/60 px-5 py-3.5">
                    @csrf
                    <div class="grid gap-2.5 sm:grid-cols-12">
                        <div class="sm:col-span-5">
                            <input
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                required
                                maxlength="100"
                                aria-label="Nama keahlian baru"
                                placeholder="Tambah keahlian baru (contoh: Laravel, Figma, PyTorch)"
                                class="h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                            >
                            @error('name')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-5">
                            <input
                                type="text"
                                name="category"
                                value="{{ old('category') }}"
                                list="skill-categories-list"
                                maxlength="80"
                                aria-label="Kategori keahlian"
                                placeholder="Kategori (contoh: Backend, Frontend, Data & AI, UI/UX)"
                                class="h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                            >
                            <datalist id="skill-categories-list">
                                @foreach ($skillCategories as $cat)
                                    <option value="{{ $cat }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div class="sm:col-span-2">
                            <x-button type="submit" variant="primary" size="sm" class="w-full">Tambah</x-button>
                        </div>
                    </div>
                </form>

                <!-- Skills List -->
                @if ($skills->isEmpty())
                    <div class="p-6">
                        <x-empty-state title="Belum ada master keahlian" description="Tambahkan keahlian baru menggunakan formulir di atas." />
                    </div>
                @else
                    <div class="hidden border-b border-border-subtle bg-slate-50/80 px-5 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 sm:grid sm:grid-cols-12 sm:gap-3">
                        <div class="sm:col-span-4">Keahlian</div>
                        <div class="sm:col-span-3">Kategori</div>
                        <div class="sm:col-span-3">Penggunaan</div>
                        <div class="text-right sm:col-span-2">Aksi</div>
                    </div>

                    <div class="divide-y divide-border-subtle/80">
                        @foreach ($skills as $skill)
                            @php
                                $usageCount = (int) $skill->user_skills_count + (int) $skill->team_requirement_skills_count;
                            @endphp
                            <div x-data="{ editing: false }" class="px-5 py-3 transition-colors hover:bg-slate-50/75">
                                <div class="grid items-center gap-2 sm:grid-cols-12 sm:gap-3">
                                    <div class="sm:col-span-4">
                                        <p class="text-sm font-semibold text-ink-primary">{{ $skill->name }}</p>
                                    </div>
                                    <div class="sm:col-span-3">
                                        @if ($skill->category)
                                            <x-badge variant="neutral">{{ $skill->category }}</x-badge>
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endif
                                    </div>
                                    <div class="text-xs tabular-nums text-ink-secondary sm:col-span-3">
                                        {{ $skill->user_skills_count }} mahasiswa &middot; {{ $skill->team_requirement_skills_count }} posisi tim
                                    </div>
                                    <div class="flex items-center gap-1.5 sm:col-span-2 sm:justify-end">
                                        <x-button type="button" variant="secondary" size="xs" @click="editing = !editing">
                                            <span x-text="editing ? 'Batal' : 'Edit'"></span>
                                        </x-button>
                                        <x-button
                                            type="button"
                                            variant="danger"
                                            size="xs"
                                            :disabled="$usageCount > 0"
                                            :title="$usageCount > 0 ? 'Tidak dapat dihapus karena masih digunakan' : 'Hapus keahlian'"
                                            @click="$dispatch('open-modal', 'delete-skill-{{ $skill->id }}')"
                                        >
                                            Hapus
                                        </x-button>
                                    </div>
                                </div>

                                <form x-show="editing" x-cloak method="POST" action="{{ route('admin.master.skills.update', $skill) }}" class="mt-3 grid gap-2.5 rounded-lg border border-border-subtle bg-slate-50 p-3 sm:grid-cols-12">
                                    @csrf
                                    @method('PUT')
                                    <div class="sm:col-span-5">
                                        <input type="text" name="name" value="{{ $skill->name }}" required maxlength="100" aria-label="Ubah nama keahlian" class="h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                    </div>
                                    <div class="sm:col-span-5">
                                        <input type="text" name="category" value="{{ $skill->category }}" maxlength="80" aria-label="Ubah kategori keahlian" class="h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <x-button type="submit" variant="primary" size="sm" class="w-full">Simpan</x-button>
                                    </div>
                                </form>

                                <x-confirm-modal
                                    :name="'delete-skill-'.$skill->id"
                                    title="Hapus Keahlian Ini?"
                                    :message="'Keahlian '.$skill->name.' akan dihapus permanen dari Data Master.'"
                                    variant="danger"
                                >
                                    <form method="POST" action="{{ route('admin.master.skills.destroy', $skill) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="danger" size="sm">Ya, Hapus</x-button>
                                    </form>
                                </x-confirm-modal>
                            </div>
                        @endforeach
                    </div>
                @endif
            @else
                <!-- Integrated Add Interest Bar -->
                <form method="POST" action="{{ route('admin.master.interests.store') }}" class="border-b border-border-subtle bg-slate-50/60 px-5 py-3.5">
                    @csrf
                    <div class="grid gap-2.5 sm:grid-cols-12">
                        <div class="sm:col-span-10">
                            <input
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                required
                                maxlength="100"
                                aria-label="Nama bidang minat baru"
                                placeholder="Tambah minat / bidang lomba baru (contoh: Smart City, EdTech, FinTech)"
                                class="h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                            >
                            @error('name')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <x-button type="submit" variant="primary" size="sm" class="w-full">Tambah</x-button>
                        </div>
                    </div>
                </form>

                <!-- Interests List -->
                @if ($interests->isEmpty())
                    <div class="p-6">
                        <x-empty-state title="Belum ada master minat" description="Tambahkan minat baru menggunakan formulir di atas." />
                    </div>
                @else
                    <div class="hidden border-b border-border-subtle bg-slate-50/80 px-5 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 sm:grid sm:grid-cols-12 sm:gap-3">
                        <div class="sm:col-span-6">Bidang Minat</div>
                        <div class="sm:col-span-4">Penggunaan</div>
                        <div class="text-right sm:col-span-2">Aksi</div>
                    </div>

                    <div class="divide-y divide-border-subtle/80">
                        @foreach ($interests as $interest)
                            @php
                                $usageCount = (int) $interest->user_interests_count + (int) $interest->team_interests_count;
                            @endphp
                            <div x-data="{ editing: false }" class="px-5 py-3 transition-colors hover:bg-slate-50/75">
                                <div class="grid items-center gap-2 sm:grid-cols-12 sm:gap-3">
                                    <div class="sm:col-span-6">
                                        <p class="text-sm font-semibold text-ink-primary">{{ $interest->name }}</p>
                                    </div>
                                    <div class="text-xs tabular-nums text-ink-secondary sm:col-span-4">
                                        {{ $interest->user_interests_count }} mahasiswa &middot; {{ $interest->team_interests_count }} tim
                                    </div>
                                    <div class="flex items-center gap-1.5 sm:col-span-2 sm:justify-end">
                                        <x-button type="button" variant="secondary" size="xs" @click="editing = !editing">
                                            <span x-text="editing ? 'Batal' : 'Edit'"></span>
                                        </x-button>
                                        <x-button
                                            type="button"
                                            variant="danger"
                                            size="xs"
                                            :disabled="$usageCount > 0"
                                            :title="$usageCount > 0 ? 'Tidak dapat dihapus karena masih digunakan' : 'Hapus minat'"
                                            @click="$dispatch('open-modal', 'delete-interest-{{ $interest->id }}')"
                                        >
                                            Hapus
                                        </x-button>
                                    </div>
                                </div>

                                <form x-show="editing" x-cloak method="POST" action="{{ route('admin.master.interests.update', $interest) }}" class="mt-3 grid gap-2.5 rounded-lg border border-border-subtle bg-slate-50 p-3 sm:grid-cols-12">
                                    @csrf
                                    @method('PUT')
                                    <div class="sm:col-span-10">
                                        <input type="text" name="name" value="{{ $interest->name }}" required maxlength="100" aria-label="Ubah nama bidang minat" class="h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <x-button type="submit" variant="primary" size="sm" class="w-full">Simpan</x-button>
                                    </div>
                                </form>

                                <x-confirm-modal
                                    :name="'delete-interest-'.$interest->id"
                                    title="Hapus Minat Ini?"
                                    :message="'Minat '.$interest->name.' akan dihapus permanen dari Data Master.'"
                                    variant="danger"
                                >
                                    <form method="POST" action="{{ route('admin.master.interests.destroy', $interest) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="danger" size="sm">Ya, Hapus</x-button>
                                    </form>
                                </x-confirm-modal>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
