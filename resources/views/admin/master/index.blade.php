@extends('layouts.app')

@section('title', 'Data Master — Panel Admin — TeamMatch')
@section('breadcrumb', 'Data Master (Keahlian & Minat)')

@section('content')
    <div class="space-y-6">
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        Data Master Platform
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Kelola daftar standar Keahlian (Skills) dan Minat (Interests) yang digunakan profil mahasiswa, posisi tim, dan mesin rekomendasi.
                    </p>
                </div>

                <!-- 2 Tabs -->
                <div class="inline-flex rounded-xl border border-border-subtle bg-surface-canvas p-1">
                    <a
                        href="{{ route('admin.master.index', ['tab' => 'skills']) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ $tab === 'skills' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:text-ink-primary' }}"
                    >
                        <span>Keahlian (Skills)</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $tab === 'skills' ? 'bg-white/20 text-white' : 'bg-white text-ink-primary' }}">
                            {{ $skills->count() }}
                        </span>
                    </a>
                    <a
                        href="{{ route('admin.master.index', ['tab' => 'interests']) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ $tab === 'interests' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:text-ink-primary' }}"
                    >
                        <span>Minat (Interests)</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $tab === 'interests' ? 'bg-white/20 text-white' : 'bg-white text-ink-primary' }}">
                            {{ $interests->count() }}
                        </span>
                    </a>
                </div>
            </div>
        </section>

        @if ($tab === 'skills')
            <!-- Form Tambah Skill Baru -->
            <section class="rounded-2xl border border-brand-light bg-brand-mint/25 p-5 shadow-xs">
                <h2 class="text-sm font-bold text-brand-dark">+ Tambah Keahlian Baru</h2>
                <form method="POST" action="{{ route('admin.master.skills.store') }}" class="mt-3 grid gap-3 sm:grid-cols-12">
                    @csrf
                    <div class="sm:col-span-5">
                        <input
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            maxlength="100"
                            placeholder="Nama keahlian (contoh: Laravel, Figma, PyTorch)"
                            class="w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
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
                            placeholder="Kategori (contoh: Backend, Frontend, AI/Data, Design)"
                            class="w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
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
                </form>
            </section>

            <!-- Daftar Skills -->
            <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                @if ($skills->isEmpty())
                    <x-empty-state title="Belum ada master keahlian" description="Tambahkan keahlian baru menggunakan formulir di atas." />
                @else
                    <div class="divide-y divide-border-subtle/70">
                        @foreach ($skills as $skill)
                            @php
                                $usageCount = (int) $skill->user_skills_count + (int) $skill->team_requirement_skills_count;
                            @endphp
                            <div x-data="{ editing: false }" class="py-3">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-bold text-ink-primary">{{ $skill->name }}</p>
                                            @if ($skill->category)
                                                <x-badge variant="neutral">{{ $skill->category }}</x-badge>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-[11px] tabular-nums text-ink-secondary">
                                            Dipakai oleh {{ $skill->user_skills_count }} mahasiswa &middot; {{ $skill->team_requirement_skills_count }} kebutuhan tim
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-1.5">
                                        <x-button type="button" variant="secondary" size="sm" @click="editing = !editing">
                                            <span x-text="editing ? 'Batal' : 'Edit'"></span>
                                        </x-button>
                                        <x-button
                                            type="button"
                                            variant="danger"
                                            size="sm"
                                            :disabled="$usageCount > 0"
                                            @click="$dispatch('open-modal', 'delete-skill-{{ $skill->id }}')"
                                        >
                                            Hapus
                                        </x-button>
                                    </div>
                                </div>

                                <form x-show="editing" x-cloak method="POST" action="{{ route('admin.master.skills.update', $skill) }}" class="mt-3 grid gap-2.5 rounded-xl border border-border-subtle bg-surface-canvas p-3 sm:grid-cols-12">
                                    @csrf
                                    @method('PUT')
                                    <div class="sm:col-span-5">
                                        <input type="text" name="name" value="{{ $skill->name }}" required maxlength="100" class="w-full rounded-lg border border-border-subtle bg-white px-3 py-1.5 text-xs text-ink-primary">
                                    </div>
                                    <div class="sm:col-span-5">
                                        <input type="text" name="category" value="{{ $skill->category }}" maxlength="80" class="w-full rounded-lg border border-border-subtle bg-white px-3 py-1.5 text-xs text-ink-primary">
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
            </section>
        @else
            <!-- Form Tambah Interest Baru -->
            <section class="rounded-2xl border border-brand-light bg-brand-mint/25 p-5 shadow-xs">
                <h2 class="text-sm font-bold text-brand-dark">+ Tambah Minat Baru</h2>
                <form method="POST" action="{{ route('admin.master.interests.store') }}" class="mt-3 grid gap-3 sm:grid-cols-12">
                    @csrf
                    <div class="sm:col-span-10">
                        <input
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            maxlength="100"
                            placeholder="Nama minat / bidang lomba (contoh: Smart City, EdTech, FinTech)"
                            class="w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                        >
                        @error('name')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <x-button type="submit" variant="primary" size="sm" class="w-full">Tambah</x-button>
                    </div>
                </form>
            </section>

            <!-- Daftar Interests -->
            <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                @if ($interests->isEmpty())
                    <x-empty-state title="Belum ada master minat" description="Tambahkan minat baru menggunakan formulir di atas." />
                @else
                    <div class="divide-y divide-border-subtle/70">
                        @foreach ($interests as $interest)
                            @php
                                $usageCount = (int) $interest->user_interests_count + (int) $interest->team_interests_count;
                            @endphp
                            <div x-data="{ editing: false }" class="py-3">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-bold text-ink-primary">{{ $interest->name }}</p>
                                        <p class="mt-0.5 text-[11px] tabular-nums text-ink-secondary">
                                            Dipakai oleh {{ $interest->user_interests_count }} mahasiswa &middot; {{ $interest->team_interests_count }} tim
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-1.5">
                                        <x-button type="button" variant="secondary" size="sm" @click="editing = !editing">
                                            <span x-text="editing ? 'Batal' : 'Edit'"></span>
                                        </x-button>
                                        <x-button
                                            type="button"
                                            variant="danger"
                                            size="sm"
                                            :disabled="$usageCount > 0"
                                            @click="$dispatch('open-modal', 'delete-interest-{{ $interest->id }}')"
                                        >
                                            Hapus
                                        </x-button>
                                    </div>
                                </div>

                                <form x-show="editing" x-cloak method="POST" action="{{ route('admin.master.interests.update', $interest) }}" class="mt-3 grid gap-2.5 rounded-xl border border-border-subtle bg-surface-canvas p-3 sm:grid-cols-12">
                                    @csrf
                                    @method('PUT')
                                    <div class="sm:col-span-10">
                                        <input type="text" name="name" value="{{ $interest->name }}" required maxlength="100" class="w-full rounded-lg border border-border-subtle bg-white px-3 py-1.5 text-xs text-ink-primary">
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
            </section>
        @endif
    </div>
@endsection
