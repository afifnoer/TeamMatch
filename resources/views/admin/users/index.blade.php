@extends('layouts.app')

@section('title', 'Manajemen Pengguna — Panel Admin — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Pengguna'],
    ]" />
@endsection

@section('content')
    @php
        use App\Enums\AdvisingStatus;
        use App\Enums\UserRole;

        $hasActiveFilter = $filters['q'] !== '' || $filters['is_active'] !== '';
    @endphp

    <div
        x-data="{
            editModalOpen: {{ $errors->any() && old('edit_action_url') ? 'true' : 'false' }},
            editUrl: @js(old('edit_action_url', '')),
            editName: @js(old('name', '')),
            editEmail: @js(old('email', '')),
            editRole: @js(old('edit_user_role', '')),
            editProdi: @js(old('prodi', '')),
            editExpertise: @js(old('expertise', '')),
            editAdvisingStatus: @js(old('advising_status', 'AVAILABLE')),
            editBio: @js(old('bio', '')),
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
        <!-- Clean Page Header -->
        <header class="flex flex-col gap-4 border-b border-border-subtle pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                    Manajemen Pengguna
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Kelola akun Mahasiswa, Dosen Pembimbing, dan Admin. Nonaktifkan akun bermasalah untuk memutus sesi aktif.
                </p>
            </div>

            <x-button :href="route('admin.users.create')" variant="primary" size="sm" class="shrink-0">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                </svg>
                Tambah Akun Baru
            </x-button>
        </header>

        <!-- Unified Tabs + Filter + Table Surface -->
        <section class="overflow-hidden rounded-xl border border-border-subtle bg-white">
            <!-- Underline Role Tabs -->
            <div class="scrollbar-thin flex items-center gap-1 overflow-x-auto border-b border-border-subtle px-5" role="tablist" aria-label="Filter peran pengguna">
                @foreach ([
                    'all' => 'Semua',
                    'student' => 'Mahasiswa',
                    'lecturer' => 'Dosen',
                    'admin' => 'Admin',
                ] as $roleKey => $roleLabel)
                    @php $activeTab = $filters['role'] === $roleKey; @endphp
                    <a
                        href="{{ route('admin.users.index', ['role' => $roleKey, 'q' => $filters['q'], 'is_active' => $filters['is_active']]) }}"
                        role="tab"
                        aria-selected="{{ $activeTab ? 'true' : 'false' }}"
                        class="relative inline-flex shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-xs font-semibold transition-colors {{ $activeTab ? 'border-brand-primary text-brand-dark' : 'border-transparent text-ink-secondary hover:text-ink-primary' }}"
                    >
                        <span>{{ $roleLabel }}</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none tabular-nums {{ $activeTab ? 'bg-brand-mint text-brand-dark' : 'bg-slate-100 text-slate-600' }}">
                            {{ $counts[$roleKey] ?? 0 }}
                        </span>
                    </a>
                @endforeach
            </div>

            <!-- Search & Status Filter Toolbar -->
            <form method="GET" action="{{ route('admin.users.index') }}" class="border-b border-border-subtle bg-slate-50/60 px-5 py-3.5">
                <input type="hidden" name="role" value="{{ $filters['role'] }}">
                <div class="grid gap-2.5 sm:grid-cols-12">
                    <div class="sm:col-span-6">
                        <input
                            type="text"
                            name="q"
                            value="{{ $filters['q'] }}"
                            aria-label="Cari pengguna"
                            placeholder="Cari nama, email, NIM, prodi, atau keahlian..."
                            class="h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                        >
                    </div>
                    @php
                        $adminUserActiveOptions = [
                            ['value' => '', 'label' => 'Semua Status Akun'],
                            ['value' => '1', 'label' => 'Aktif'],
                            ['value' => '0', 'label' => 'Diblokir / Nonaktif'],
                        ];
                    @endphp
                    <div class="sm:col-span-3">
                        <x-select
                            name="is_active"
                            :options="$adminUserActiveOptions"
                            :value="(string) ($filters['is_active'] ?? '')"
                            placeholder="Semua Status Akun"
                            size="sm"
                            rounded="lg"
                            aria-label="Filter status akun"
                        />
                    </div>
                    <div class="flex items-center gap-2 sm:col-span-3">
                        <x-button type="submit" variant="primary" size="sm" class="flex-1">Cari</x-button>
                        @if ($hasActiveFilter)
                            <x-button :href="route('admin.users.index', ['role' => $filters['role']])" variant="ghost" size="sm">Reset</x-button>
                        @endif
                    </div>
                </div>
            </form>

            <!-- Users Table -->
            @if ($users->isEmpty())
                <div class="p-6">
                    <x-empty-state
                        title="Pengguna tidak ditemukan"
                        description="Tidak ada akun yang cocok dengan filter pencarian saat ini."
                    />
                </div>
            @else
                <div class="scrollbar-thin overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
                        <thead class="bg-slate-50/80">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 pr-4 pl-5">Pengguna</th>
                                <th class="px-3 py-3">Peran &amp; Profil</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="py-3 pr-5 pl-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/80 bg-white">
                            @foreach ($users as $u)
                                @php
                                    $isSelf = (int) $u->id === (int) auth()->id();
                                    $roleBadgeVariant = match ($u->role) {
                                        UserRole::ADMIN => 'info',
                                        UserRole::LECTURER => 'success',
                                        UserRole::STUDENT => 'neutral',
                                    };
                                    $roleDisplay = match ($u->role) {
                                        UserRole::ADMIN => 'Admin',
                                        UserRole::LECTURER => 'Dosen',
                                        UserRole::STUDENT => 'Mahasiswa',
                                    };
                                    $uInitials = collect(explode(' ', trim((string) $u->name)))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn (string $part) => strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('');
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
                                <tr class="transition-colors hover:bg-slate-50/75">
                                    <td class="py-3.5 pr-4 pl-5">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-ink-primary">
                                                {{ $uInitials }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-ink-primary">{{ $u->name }}</p>
                                                <p class="truncate text-xs text-ink-secondary">{{ $u->email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5 text-xs">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-badge :variant="$roleBadgeVariant">{{ $roleDisplay }}</x-badge>
                                            @if ($u->isStudent() && $u->studentProfile)
                                                <span class="tabular-nums text-ink-secondary">
                                                    NIM {{ $u->studentProfile->nim }} &middot; {{ $u->studentProfile->prodi }} &middot; Profil {{ $u->studentProfile->profile_completion }}%
                                                </span>
                                            @elseif ($u->isLecturer() && $u->lecturerProfile)
                                                <span class="text-ink-secondary">
                                                    {{ $u->lecturerProfile->prodi }} &middot; {{ $u->lecturerProfile->advising_status->value }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <x-badge :variant="$u->is_active ? 'success' : 'error'" dot="true">
                                            {{ $u->is_active ? 'Aktif' : 'Diblokir' }}
                                        </x-badge>
                                    </td>
                                    <td class="py-3.5 pr-5 pl-3 text-right">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <x-button
                                                type="button"
                                                variant="secondary"
                                                size="xs"
                                                x-on:click="openEditModal({{ \Illuminate\Support\Js::from($editPayload) }})"
                                            >
                                                Edit
                                            </x-button>

                                            @if (! $isSelf)
                                                <x-button
                                                    type="button"
                                                    :variant="$u->is_active ? 'danger' : 'primary'"
                                                    size="xs"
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
                    <div class="border-t border-border-subtle bg-slate-50/50 px-5 py-3">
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
            <div x-show="editModalOpen" x-transition.opacity @click="editModalOpen = false" class="fixed inset-0 bg-slate-900/45"></div>

            <div x-show="editModalOpen" x-transition class="relative z-10 max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl border border-border-subtle bg-white shadow-xl">
                <form method="POST" :action="editUrl">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_action_url" :value="editUrl">
                    <input type="hidden" name="edit_user_role" :value="editRole">
                    <div class="space-y-4 p-5 sm:p-6">
                        <h3 class="text-base font-bold text-ink-primary">Edit Data Akun</h3>

                        <div>
                            <label for="edit_user_name" class="block text-xs font-semibold text-ink-primary">Nama Lengkap</label>
                            <input id="edit_user_name" name="name" type="text" x-model="editName" required class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle px-3 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                            @error('name')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="edit_user_email" class="block text-xs font-semibold text-ink-primary">Email</label>
                            <input id="edit_user_email" name="email" type="email" x-model="editEmail" required class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle px-3 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                            @error('email')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="edit_user_password" class="block text-xs font-semibold text-ink-primary">Password Baru (Opsional)</label>
                            <input id="edit_user_password" name="password" type="password" placeholder="Kosongkan jika tidak ingin mengubah" class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle px-3 text-sm text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                            @error('password')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <template x-if="editRole === 'lecturer'">
                            <div class="space-y-3 rounded-lg border border-border-subtle bg-slate-50/70 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Profil Dosen Pembimbing</p>
                                <div>
                                    <label for="edit_lec_prodi" class="block text-xs font-semibold text-ink-primary">Program Studi</label>
                                    <input id="edit_lec_prodi" name="prodi" type="text" x-model="editProdi" class="mt-1 block h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                                </div>
                                <div>
                                    <label for="edit_lec_expertise" class="block text-xs font-semibold text-ink-primary">Bidang Keahlian</label>
                                    <textarea id="edit_lec_expertise" name="expertise" rows="2" x-model="editExpertise" class="mt-1 block w-full rounded-lg border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"></textarea>
                                </div>
                                @php
                                    $editLecturerStatusOptions = [
                                        ['value' => 'AVAILABLE', 'label' => 'AVAILABLE (Bersedia Membimbing)'],
                                        ['value' => 'FULL', 'label' => 'FULL (Penuh)'],
                                    ];
                                @endphp
                                <div>
                                    <label for="edit_lec_status" class="block text-xs font-semibold text-ink-primary">Status Ketersediaan</label>
                                    <x-select
                                        id="edit_lec_status"
                                        name="advising_status"
                                        model="editAdvisingStatus"
                                        :options="$editLecturerStatusOptions"
                                        value="AVAILABLE"
                                        placeholder="Pilih status ketersediaan"
                                        size="sm"
                                        rounded="lg"
                                        class="mt-1"
                                    />
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-border-subtle bg-slate-50/75 px-5 py-3.5 sm:px-6">
                        <x-button type="button" variant="secondary" size="sm" @click="editModalOpen = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
