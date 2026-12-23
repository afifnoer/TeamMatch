@extends('layouts.app')

@section('title', 'Tambah Akun Baru — Panel Admin — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Pengguna', 'url' => route('admin.users.index')],
        ['label' => 'Tambah Akun'],
    ]" />
@endsection

@section('content')
    @php
        use App\Enums\AdvisingStatus;
        use App\Enums\UserRole;

        $initialRole = old('role', UserRole::LECTURER->value);
    @endphp

    <div class="mx-auto max-w-2xl space-y-6">
        <!-- Clean Page Header -->
        <header class="border-b border-border-subtle pb-5">
            <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                Tambah Akun Pengguna Baru
            </h1>
            <p class="mt-1 text-sm text-ink-secondary">
                Akun yang dibuat melalui Panel Admin otomatis terverifikasi emailnya dan langsung aktif.
            </p>
        </header>

        <section
            x-data="{ role: @js($initialRole) }"
            class="overflow-hidden rounded-xl border border-border-subtle bg-white"
        >
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf

                <div class="space-y-6 p-5 sm:p-6">
                    <!-- Pilih Peran -->
                    <div>
                        <span class="block text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Peran Akun <span class="text-red-600">*</span>
                        </span>
                        <div class="mt-2.5 grid gap-2.5 sm:grid-cols-3">
                            @foreach ([
                                UserRole::LECTURER->value => ['label' => 'Dosen Pembimbing', 'desc' => 'Portal Dosen + Profil'],
                                UserRole::ADMIN->value => ['label' => 'Admin', 'desc' => 'Panel Moderasi'],
                                UserRole::STUDENT->value => ['label' => 'Mahasiswa', 'desc' => 'Portal Mahasiswa'],
                            ] as $val => $meta)
                                <label
                                    class="flex cursor-pointer items-start gap-2.5 rounded-lg border p-3 transition-colors"
                                    :class="role === @js($val) ? 'border-brand-primary bg-emerald-50/60 ring-1 ring-brand-primary/20' : 'border-border-subtle bg-white hover:bg-slate-50'"
                                >
                                    <input type="radio" name="role" value="{{ $val }}" x-model="role" class="mt-0.5 accent-brand-primary">
                                    <div>
                                        <p class="text-xs font-semibold text-ink-primary">{{ $meta['label'] }}</p>
                                        <p class="mt-0.5 text-[11px] text-ink-secondary">{{ $meta['desc'] }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        @error('role')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Data Akun Dasar -->
                    <div class="border-t border-border-subtle pt-5">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Informasi Akun</p>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="name" class="block text-xs font-semibold text-ink-primary">Nama Lengkap <span class="text-red-600">*</span></label>
                                <input id="name" name="name" type="text" value="{{ old('name') }}" required class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle px-3 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                @error('name')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="email" class="block text-xs font-semibold text-ink-primary">Email Institusi <span class="text-red-600">*</span></label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle px-3 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                @error('email')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password" class="block text-xs font-semibold text-ink-primary">Kata Sandi <span class="text-red-600">*</span></label>
                                <input id="password" name="password" type="password" required minlength="8" class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle px-3 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                @error('password')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold text-ink-primary">Konfirmasi Kata Sandi <span class="text-red-600">*</span></label>
                                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle px-3 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                            </div>
                        </div>
                    </div>

                    <!-- Field Khusus Dosen Pembimbing -->
                    <div x-show="role === 'lecturer'" x-cloak class="space-y-4 rounded-lg border border-border-subtle bg-slate-50/70 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Profil Dosen Pembimbing</p>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="lec_prodi" class="block text-xs font-semibold text-ink-primary">Program Studi <span class="text-red-600">*</span></label>
                                <select id="lec_prodi" name="prodi" :disabled="role !== 'lecturer'" class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle bg-white px-3 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                    <option value="">-- Pilih Prodi --</option>
                                    @foreach ($prodiOptions as $option)
                                        <option value="{{ $option }}" @selected(old('prodi') === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                                @error('prodi')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="advising_status" class="block text-xs font-semibold text-ink-primary">Status Ketersediaan</label>
                                <select id="advising_status" name="advising_status" :disabled="role !== 'lecturer'" class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle bg-white px-3 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                    <option value="{{ AdvisingStatus::AVAILABLE->value }}" @selected(old('advising_status', 'AVAILABLE') === 'AVAILABLE')>Bersedia Membimbing (AVAILABLE)</option>
                                    <option value="{{ AdvisingStatus::FULL->value }}" @selected(old('advising_status') === 'FULL')>Penuh (FULL)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="expertise" class="block text-xs font-semibold text-ink-primary">Bidang Keahlian / Minat Riset <span class="text-red-600">*</span></label>
                            <textarea id="expertise" name="expertise" rows="2" :disabled="role !== 'lecturer'" placeholder="Contoh: Artificial Intelligence, Data Mining, Rekayasa Perangkat Lunak" class="mt-1.5 block w-full rounded-lg border border-border-subtle bg-white px-3 py-2 text-sm text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">{{ old('expertise') }}</textarea>
                            @error('expertise')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="bio" class="block text-xs font-semibold text-ink-primary">Bio Singkat (Opsional)</label>
                            <textarea id="bio" name="bio" rows="2" :disabled="role !== 'lecturer'" class="mt-1.5 block w-full rounded-lg border border-border-subtle bg-white px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">{{ old('bio') }}</textarea>
                        </div>
                    </div>

                    <!-- Field Khusus Mahasiswa -->
                    <div x-show="role === 'student'" x-cloak class="space-y-4 rounded-lg border border-border-subtle bg-slate-50/70 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Informasi Awal Profil Mahasiswa</p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="nim" class="block text-xs font-semibold text-ink-primary">NIM <span class="text-red-600">*</span></label>
                                <input id="nim" name="nim" type="text" value="{{ old('nim') }}" :disabled="role !== 'student'" class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle bg-white px-3 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                @error('nim')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="stu_prodi" class="block text-xs font-semibold text-ink-primary">Program Studi <span class="text-red-600">*</span></label>
                                <select id="stu_prodi" name="prodi" :disabled="role !== 'student'" class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle bg-white px-3 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                    <option value="">-- Pilih Prodi --</option>
                                    @foreach ($prodiOptions as $option)
                                        <option value="{{ $option }}" @selected(old('prodi') === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                                @error('prodi')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-border-subtle bg-slate-50/75 px-5 py-3.5 sm:px-6">
                    <x-button :href="route('admin.users.index')" variant="secondary" size="sm">Batal</x-button>
                    <x-button type="submit" variant="primary" size="sm">Simpan Akun Baru</x-button>
                </div>
            </form>
        </section>
    </div>
@endsection
