@extends('layouts.app')

@section('title', 'Tambah Akun Baru — Panel Admin — TeamMatch')
@section('breadcrumb', 'Manajemen Pengguna / Tambah Akun')

@section('content')
    @php
        use App\Enums\AdvisingStatus;
        use App\Enums\UserRole;

        $initialRole = old('role', UserRole::LECTURER->value);
    @endphp

    <div class="space-y-6">
        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-secondary hover:text-brand-dark">
            &larr; Kembali ke Manajemen Pengguna
        </a>

        <section
            x-data="{ role: @js($initialRole) }"
            class="mx-auto max-w-2xl rounded-2xl border border-border-subtle bg-white p-6 shadow-xs"
        >
            <h1 class="text-xl font-extrabold tracking-tight text-ink-primary">Tambah Akun Pengguna Baru</h1>
            <p class="mt-1 text-sm text-ink-secondary">
                Akun yang dibuat oleh Admin otomatis terverifikasi emailnya (`DEC-05`) dan langsung aktif.
            </p>

            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-6 space-y-5">
                @csrf

                <!-- Pilih Peran -->
                <div>
                    <span class="block text-xs font-semibold text-ink-primary">Peran Akun <span class="text-red-600">*</span></span>
                    <div class="mt-2 grid gap-2.5 sm:grid-cols-3">
                        @foreach ([
                            UserRole::LECTURER->value => ['label' => 'Dosen Pembimbing', 'desc' => 'Portal Dosen + Profil'],
                            UserRole::ADMIN->value => ['label' => 'Admin', 'desc' => 'Panel Moderasi'],
                            UserRole::STUDENT->value => ['label' => 'Mahasiswa', 'desc' => 'Portal Mahasiswa'],
                        ] as $val => $meta)
                            <label
                                class="flex cursor-pointer items-start gap-2.5 rounded-xl border p-3 transition"
                                :class="role === @js($val) ? 'border-brand-primary bg-brand-mint/35' : 'border-border-subtle bg-white hover:bg-surface-canvas'"
                            >
                                <input type="radio" name="role" value="{{ $val }}" x-model="role" class="mt-0.5 accent-brand-primary">
                                <div>
                                    <p class="text-xs font-bold text-ink-primary">{{ $meta['label'] }}</p>
                                    <p class="text-[11px] text-ink-secondary">{{ $meta['desc'] }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('role')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Data Akun Dasar -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="block text-xs font-semibold text-ink-primary">Nama Lengkap <span class="text-red-600">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required class="mt-1.5 block w-full rounded-xl border border-border-subtle px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                        @error('name')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-ink-primary">Email Institusi <span class="text-red-600">*</span></label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-1.5 block w-full rounded-xl border border-border-subtle px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                        @error('email')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-ink-primary">Kata Sandi <span class="text-red-600">*</span></label>
                        <input id="password" name="password" type="password" required minlength="8" class="mt-1.5 block w-full rounded-xl border border-border-subtle px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                        @error('password')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-ink-primary">Konfirmasi Kata Sandi <span class="text-red-600">*</span></label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="mt-1.5 block w-full rounded-xl border border-border-subtle px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                    </div>
                </div>

                <!-- Field Khusus Dosen Pembimbing (otomatis tampil saat role === 'lecturer') -->
                <div x-show="role === 'lecturer'" x-cloak class="space-y-4 rounded-2xl border border-brand-light bg-brand-mint/25 p-5">
                    <p class="text-xs font-bold text-brand-dark">Informasi Profil Dosen Pembimbing</p>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="lec_prodi" class="block text-xs font-semibold text-ink-primary">Program Studi <span class="text-red-600">*</span></label>
                            <select id="lec_prodi" name="prodi" :disabled="role !== 'lecturer'" class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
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
                            <select id="advising_status" name="advising_status" :disabled="role !== 'lecturer'" class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                <option value="{{ AdvisingStatus::AVAILABLE->value }}" @selected(old('advising_status', 'AVAILABLE') === 'AVAILABLE')>Bersedia Membimbing (AVAILABLE)</option>
                                <option value="{{ AdvisingStatus::FULL->value }}" @selected(old('advising_status') === 'FULL')>Penuh (FULL)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="expertise" class="block text-xs font-semibold text-ink-primary">Bidang Keahlian / Minat Riset <span class="text-red-600">*</span></label>
                        <textarea id="expertise" name="expertise" rows="2" :disabled="role !== 'lecturer'" placeholder="Contoh: Artificial Intelligence, Data Mining, Rekayasa Perangkat Lunak" class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">{{ old('expertise') }}</textarea>
                        @error('expertise')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="bio" class="block text-xs font-semibold text-ink-primary">Bio Singkat (Opsional)</label>
                        <textarea id="bio" name="bio" rows="2" :disabled="role !== 'lecturer'" class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">{{ old('bio') }}</textarea>
                    </div>
                </div>

                <!-- Field Khusus Mahasiswa -->
                <div x-show="role === 'student'" x-cloak class="space-y-4 rounded-2xl border border-border-subtle bg-surface-canvas p-5">
                    <p class="text-xs font-bold text-ink-primary">Informasi Awal Profil Mahasiswa</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="nim" class="block text-xs font-semibold text-ink-primary">NIM <span class="text-red-600">*</span></label>
                            <input id="nim" name="nim" type="text" value="{{ old('nim') }}" :disabled="role !== 'student'" class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                            @error('nim')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="stu_prodi" class="block text-xs font-semibold text-ink-primary">Program Studi <span class="text-red-600">*</span></label>
                            <select id="stu_prodi" name="prodi" :disabled="role !== 'student'" class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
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

                <div class="flex justify-end gap-2 border-t border-border-subtle pt-4">
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center rounded-xl border border-border-subtle bg-white px-4 py-2 text-xs font-semibold text-ink-primary hover:bg-surface-canvas">Batal</a>
                    <x-button type="submit" variant="primary">Simpan Akun Baru</x-button>
                </div>
            </form>
        </section>
    </div>
@endsection
