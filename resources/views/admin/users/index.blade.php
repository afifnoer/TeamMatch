@extends('layouts.app')

@section('title', 'Manajemen Pengguna — Panel Admin — TeamMatch')
@section('breadcrumb', 'Manajemen Pengguna')

@section('content')
    @php
        use App\Enums\AdvisingStatus;
        use App\Enums\UserRole;
    @endphp

    <div
        x-data="{
            editModalOpen: false,
            editUrl: '',
            editName: '',
            editEmail: '',
            editRole: '',
            editProdi: '',
            editExpertise: '',
            editAdvisingStatus: 'AVAILABLE',
            editBio: '',
            openEditModal(user) {
                this.editUrl = user.update_url;
                this.editName = user.name;
                this.editEmail = user.email;
                this.editRole = user.role;
                this.editProdi = user.prodi || '';
                this.editExpertise = user.expertise || '';
                this.editAdvisingStatus = user.advising_status || 'AVAILABLE';
                this.editBio = user.bio || '';
                this.editModalOpen = true;
            }
        }"
        class="space-y-6"
    >
        <!-- Header + Tabs + Search -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        Manajemen Pengguna
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Kelola akun Mahasiswa, Dosen Pembimbing, dan Admin. Blokir akun spam untuk menghentikan sesi secara instan.
                    </p>
                </div>

                <a
                    href="{{ route('admin.users.create') }}"
                    class="inline-flex shrink-0 items-center justify-center rounded-xl bg-brand-primary px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-brand-secondary"
                >
                    + Tambah Akun Baru
                </a>
            </div>

            <!-- Role Tabs -->
            <div class="mt-5 flex flex-wrap items-center gap-2 border-b border-border-subtle pb-4">
                @foreach ([
                    'all' => 'Semua',
                    'student' => 'Mahasiswa',
                    'lecturer' => 'Dosen',
                    'admin' => 'Admin',
                ] as $roleKey => $roleLabel)
                    <a
                        href="{{ route('admin.users.index', ['role' => $roleKey, 'q' => $filters['q'], 'is_active' => $filters['is_active']]) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $filters['role'] === $roleKey ? 'bg-brand-primary text-white shadow-xs' : 'bg-surface-canvas text-ink-secondary hover:text-ink-primary' }}"
                    >
                        <span>{{ $roleLabel }}</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $filters['role'] === $roleKey ? 'bg-white/20 text-white' : 'bg-white text-ink-primary' }}">
                            {{ $counts[$roleKey] ?? 0 }}
                        </span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.users.index') }}" class="mt-4 grid gap-3 sm:grid-cols-12">
                <input type="hidden" name="role" value="{{ $filters['role'] }}">
                <div class="sm:col-span-6">
                    <input
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Cari nama, email, NIM, prodi, atau keahlian..."
                        class="w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                </div>
                <div class="sm:col-span-3">
                    <select
                        name="is_active"
                        class="w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                        <option value="">Semua Status Akun</option>
                        <option value="1" @selected($filters['is_active'] === '1')>Aktif</option>
                        <option value="0" @selected($filters['is_active'] === '0')>Diblokir / Nonaktif</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 sm:col-span-3">
                    <x-button type="submit" variant="primary" size="sm" class="flex-1">Cari</x-button>
                    @if ($filters['q'] !== '' || $filters['is_active'] !== '')
                        <a href="{{ route('admin.users.index', ['role' => $filters['role']]) }}" class="text-xs font-semibold text-ink-secondary hover:text-brand-dark">Reset</a>
                    @endif
                </div>
            </form>
        </section>

        <!-- Users Table -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            @if ($users->isEmpty())
                <x-empty-state
                    title="Pengguna tidak ditemukan"
                    description="Tidak ada akun yang cocok dengan filter pencarian saat ini."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
                        <thead>
                            <tr class="text-xs font-semibold text-ink-secondary">
                                <th class="py-2.5 pr-4">Pengguna</th>
                                <th class="py-2.5 pr-4">Peran &amp; Profil</th>
                                <th class="py-2.5 pr-4">Status</th>
                                <th class="py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/70">
                            @foreach ($users as $u)
                                @php
                                    $isSelf = (int) $u->id === (int) auth()->id();
                                    $roleBadgeVariant = match ($u->role) {
                                        UserRole::ADMIN => 'info',
                                        UserRole::LECTURER => 'success',
                                        UserRole::STUDENT => 'neutral',
                                    };
                                    $editPayload = [
                                        'update_url' => route('admin.users.update', $u),
                                        'name' => $u->name,
                                        'email' => $u->email,
                                        'role' => $u->role->value,
                                        'prodi' => $u->isLecturer() ? $u->lecturerProfile?->prodi : $u->studentProfile?->prodi,
                                        'expertise' => $u->lecturerProfile?->expertise,
                                        'advising_status' => $u->lecturerProfile?->advising_status?->value ?? AdvisingStatus::AVAILABLE->value,
                                        'bio' => $u->lecturerProfile?->bio,
                                    ];
                                @endphp
                                <tr class="transition hover:bg-surface-canvas/70">
                                    <td class="py-3.5 pr-4">
                                        <p class="font-bold text-ink-primary">{{ $u->name }}</p>
                                        <p class="text-xs text-ink-secondary">{{ $u->email }}</p>
                                    </td>
                                    <td class="py-3.5 pr-4 text-xs">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-badge :variant="$roleBadgeVariant">{{ ucfirst($u->role->value) }}</x-badge>
                                            @if ($u->isStudent() && $u->studentProfile)
                                                <span class="text-ink-secondary">
                                                    NIM {{ $u->studentProfile->nim }} &middot; {{ $u->studentProfile->prodi }} ({{ $u->studentProfile->profile_completion }}%)
                                                </span>
                                            @elseif ($u->isLecturer() && $u->lecturerProfile)
                                                <span class="text-ink-secondary">
                                                    {{ $u->lecturerProfile->prodi }} &middot; {{ $u->lecturerProfile->advising_status->value }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 pr-4">
                                        <x-badge :variant="$u->is_active ? 'success' : 'error'">
                                            {{ $u->is_active ? 'Aktif' : 'Diblokir' }}
                                        </x-badge>
                                    </td>
                                    <td class="py-3.5 text-right">
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <x-button
                                                type="button"
                                                variant="secondary"
                                                size="sm"
                                                @click="openEditModal(@js($editPayload))"
                                            >
                                                Edit
                                            </x-button>

                                            @if (! $isSelf)
                                                <x-button
                                                    type="button"
                                                    :variant="$u->is_active ? 'danger' : 'primary'"
                                                    size="sm"
                                                    @click="$dispatch('open-modal', 'toggle-user-{{ $u->id }}')"
                                                >
                                                    {{ $u->is_active ? 'Blokir' : 'Aktifkan' }}
                                                </x-button>

                                                <x-confirm-modal
                                                    :name="'toggle-user-'.$u->id"
                                                    :title="$u->is_active ? 'Blokir Akun Ini?' : 'Aktifkan Kembali Akun?'"
                                                    :message="$u->is_active
                                                        ? 'Akun '.$u->name.' akan dinonaktifkan dan seluruh sesi login aktifnya segera dihentikan.'
                                                        : 'Akun '.$u->name.' akan diaktifkan kembali dan dapat masuk ke platform.'"
                                                    :variant="$u->is_active ? 'danger' : 'primary'"
                                                >
                                                    <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <x-button type="submit" :variant="$u->is_active ? 'danger' : 'primary'" size="sm">
                                                            {{ $u->is_active ? 'Ya, Blokir Akun' : 'Ya, Aktifkan' }}
                                                        </x-button>
                                                    </form>
                                                </x-confirm-modal>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="mt-4 border-t border-border-subtle pt-4">
                        {{ $users->links() }}
                    </div>
                @endif
            @endif
        </section>

        <!-- Modal Edit Pengguna -->
        <div
            x-show="editModalOpen"
            x-cloak
            @keydown.escape.window="editModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Edit Data Pengguna"
        >
            <div x-show="editModalOpen" x-transition.opacity @click="editModalOpen = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>

            <div x-show="editModalOpen" x-transition class="relative z-10 max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-border-subtle bg-white p-6 shadow-xl">
                <h3 class="text-base font-bold text-ink-primary">Edit Data Akun</h3>
                <form method="POST" :action="editUrl" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="edit_user_name" class="block text-xs font-semibold text-ink-primary">Nama Lengkap</label>
                        <input id="edit_user_name" name="name" type="text" x-model="editName" required class="mt-1 block w-full rounded-xl border border-border-subtle px-3.5 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                    </div>
                    <div>
                        <label for="edit_user_email" class="block text-xs font-semibold text-ink-primary">Email</label>
                        <input id="edit_user_email" name="email" type="email" x-model="editEmail" required class="mt-1 block w-full rounded-xl border border-border-subtle px-3.5 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                    </div>
                    <div>
                        <label for="edit_user_password" class="block text-xs font-semibold text-ink-primary">Password Baru (Opsional)</label>
                        <input id="edit_user_password" name="password" type="password" placeholder="Kosongkan jika tidak ingin mengubah" class="mt-1 block w-full rounded-xl border border-border-subtle px-3.5 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                    </div>

                    <template x-if="editRole === 'lecturer'">
                        <div class="space-y-3 rounded-xl border border-brand-light bg-brand-mint/20 p-4">
                            <p class="text-xs font-bold text-brand-dark">Profil Dosen Pembimbing</p>
                            <div>
                                <label class="block text-xs font-semibold text-ink-primary">Prodi</label>
                                <input name="prodi" type="text" x-model="editProdi" class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-primary">Bidang Keahlian</label>
                                <textarea name="expertise" rows="2" x-model="editExpertise" class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-primary">Status Ketersediaan</label>
                                <select name="advising_status" x-model="editAdvisingStatus" class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary">
                                    <option value="AVAILABLE">AVAILABLE</option>
                                    <option value="FULL">FULL</option>
                                </select>
                            </div>
                        </div>
                    </template>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="editModalOpen = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
