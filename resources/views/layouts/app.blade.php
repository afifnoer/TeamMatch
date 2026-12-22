<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — TeamMatch')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="alternate icon" type="image/png" href="{{ asset('images/logo-teammatch.png') }}">
    <script>
        try {
            if (localStorage.getItem('teammatch.sidebar.collapsed') === '1') {
                document.documentElement.classList.add('sidebar-is-collapsed');
            }
        } catch (e) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface-canvas font-sans text-ink-primary antialiased selection:bg-brand-mint selection:text-brand-dark">
    @php
        use App\Enums\RequestStatus;
        use App\Enums\UserRole;
        use App\Models\AdvisorRequest;
        use App\Models\ConversationMember;
        use App\Models\Invitation;
        use App\Models\Message;
        use App\Support\DateTimeHelper;
        use Illuminate\Support\Facades\Route;

        $authUser = auth()->user();
        $role = $authUser?->role ?? UserRole::STUDENT;

        $roleLabel = match ($role) {
            UserRole::STUDENT => 'Portal Mahasiswa',
            UserRole::LECTURER => 'Portal Dosen',
            UserRole::ADMIN => 'Panel Admin',
        };

        $profileCompletion = $role === UserRole::STUDENT
            ? (int) ($authUser?->studentProfile?->profile_completion ?? 0)
            : 0;
        $minProfileCompletion = (int) config('teammatch.profile_completion_min', 70);

        $unreadNotificationsCount = $authUser
            ? $authUser->appNotifications()->whereNull('read_at')->count()
            : 0;

        $recentNotifications = $authUser
            ? $authUser->appNotifications()->orderByDesc('created_at')->limit(5)->get()
            : collect();

        $pendingInvitationsBadge = ($authUser && $role === UserRole::STUDENT)
            ? Invitation::query()
                ->where('receiver_id', $authUser->id)
                ->where('status', RequestStatus::PENDING->value)
                ->where(static fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->count()
            : 0;

        $pendingAdvisorRequestsBadge = ($authUser && $role === UserRole::LECTURER)
            ? AdvisorRequest::query()
                ->where('lecturer_id', $authUser->id)
                ->where('status', RequestStatus::PENDING->value)
                ->where('expires_at', '>', now())
                ->count()
            : 0;

        $unreadChatBadge = 0;
        if ($authUser && in_array($role, [UserRole::STUDENT, UserRole::LECTURER], true)) {
            $convMemberships = ConversationMember::query()
                ->where('user_id', $authUser->id)
                ->get(['conversation_id', 'last_read_at']);

            if ($convMemberships->isNotEmpty()) {
                $unreadChatBadge = Message::query()
                    ->where('sender_id', '!=', $authUser->id)
                    ->where(static function ($query) use ($convMemberships): void {
                        foreach ($convMemberships as $cm) {
                            $query->orWhere(static function ($sub) use ($cm): void {
                                $sub->where('conversation_id', $cm->conversation_id);
                                if ($cm->last_read_at !== null) {
                                    $sub->where('created_at', '>', $cm->last_read_at);
                                }
                            });
                        }
                    })
                    ->count();
            }
        }

        $initialTopbarNotifications = $recentNotifications->map(static function ($notif): array {
            $url = is_array($notif->data) && isset($notif->data['url']) && is_string($notif->data['url'])
                ? $notif->data['url']
                : null;

            return [
                'id' => (int) $notif->id,
                'title' => (string) $notif->title,
                'message' => (string) $notif->message,
                'unread' => $notif->read_at === null,
                'url' => ($url !== null && str_starts_with($url, '/')) ? $url : null,
                'read_url' => Route::has('notifications.read') ? route('notifications.read', $notif) : '#',
                'created_at_human' => DateTimeHelper::formatDateTimeWib($notif->created_at),
            ];
        })->values()->all();

        $sidebarGroups = match ($role) {
            UserRole::STUDENT => [
                [
                    'heading' => 'Utama',
                    'items' => [
                        ['key' => 'dashboard', 'label' => 'Dashboard', 'route' => 'student.dashboard', 'active' => 'student.dashboard', 'icon' => 'home', 'badge' => null],
                        ['key' => 'competitions', 'label' => 'Kompetisi', 'route' => 'competitions.index', 'active' => 'competitions.*', 'icon' => 'trophy', 'badge' => null],
                        ['key' => 'explore', 'label' => 'Cari Tim', 'route' => 'teams.explore', 'active' => 'teams.explore', 'icon' => 'search', 'badge' => null],
                    ],
                ],
                [
                    'heading' => 'Kolaborasi',
                    'items' => [
                        ['key' => 'my-teams', 'label' => 'Tim Saya', 'route' => 'teams.my', 'active' => 'teams.*', 'icon' => 'users', 'badge' => null],
                        ['key' => 'recruitment', 'label' => 'Rekrutmen', 'route' => 'recruitment.index', 'active' => 'recruitment.*', 'icon' => 'inbox', 'badge' => $pendingInvitationsBadge],
                        ['key' => 'chat', 'label' => 'Chat Tim', 'route' => 'chat.index', 'active' => 'chat.*', 'icon' => 'chat', 'badge' => $unreadChatBadge],
                    ],
                ],
                [
                    'heading' => 'Akun',
                    'items' => [
                        ['key' => 'profile', 'label' => 'Profil Saya', 'route' => 'student.profile.edit', 'active' => 'student.profile.*', 'icon' => 'user', 'badge' => null],
                    ],
                ],
            ],
            UserRole::LECTURER => [
                [
                    'heading' => 'Utama',
                    'items' => [
                        ['key' => 'dashboard', 'label' => 'Dashboard', 'route' => 'lecturer.dashboard', 'active' => 'lecturer.dashboard', 'icon' => 'home', 'badge' => null],
                        ['key' => 'requests', 'label' => 'Pengajuan Bimbingan', 'route' => 'lecturer.requests.index', 'active' => 'lecturer.requests.*', 'icon' => 'inbox', 'badge' => $pendingAdvisorRequestsBadge],
                        ['key' => 'teams', 'label' => 'Tim Bimbingan', 'route' => 'lecturer.teams.index', 'active' => 'lecturer.teams.*', 'icon' => 'users', 'badge' => null],
                    ],
                ],
                [
                    'heading' => 'Komunikasi & Akun',
                    'items' => [
                        ['key' => 'chat', 'label' => 'Chat Tim', 'route' => 'chat.index', 'active' => 'chat.*', 'icon' => 'chat', 'badge' => $unreadChatBadge],
                        ['key' => 'competitions', 'label' => 'Kompetisi', 'route' => 'competitions.index', 'active' => 'competitions.*', 'icon' => 'trophy', 'badge' => null],
                        ['key' => 'profile', 'label' => 'Profil Dosen', 'route' => 'lecturer.profile.edit', 'active' => 'lecturer.profile.*', 'icon' => 'user', 'badge' => null],
                    ],
                ],
            ],
            UserRole::ADMIN => [
                [
                    'heading' => 'Ringkasan',
                    'items' => [
                        ['key' => 'dashboard', 'label' => 'Dashboard & Laporan', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'home', 'badge' => null],
                    ],
                ],
                [
                    'heading' => 'Operasional',
                    'items' => [
                        ['key' => 'competitions', 'label' => 'Manajemen Kompetisi', 'route' => 'admin.competitions.index', 'active' => 'admin.competitions.*', 'icon' => 'trophy', 'badge' => null],
                        ['key' => 'teams', 'label' => 'Pengawasan Tim', 'route' => 'admin.teams.index', 'active' => 'admin.teams.*', 'icon' => 'users', 'badge' => null],
                        ['key' => 'users', 'label' => 'Manajemen Pengguna', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'icon' => 'user-group', 'badge' => null],
                    ],
                ],
                [
                    'heading' => 'Sistem',
                    'items' => [
                        ['key' => 'master', 'label' => 'Data Master', 'route' => 'admin.master.index', 'active' => 'admin.master.*', 'icon' => 'layers', 'badge' => null],
                        ['key' => 'logs', 'label' => 'Riwayat Aktivitas', 'route' => 'admin.activity-logs.index', 'active' => 'admin.activity-logs.*', 'icon' => 'shield', 'badge' => null],
                    ],
                ],
            ],
        };

        $mobileBottomItems = match ($role) {
            UserRole::STUDENT => [
                ['label' => 'Dashboard', 'route' => 'student.dashboard', 'active' => 'student.dashboard', 'icon' => 'home'],
                ['label' => 'Kompetisi', 'route' => 'competitions.index', 'active' => 'competitions.*', 'icon' => 'trophy'],
                ['label' => 'Cari Tim', 'route' => 'teams.explore', 'active' => 'teams.explore', 'icon' => 'search'],
                ['label' => 'Tim Saya', 'route' => 'teams.my', 'active' => 'teams.*', 'icon' => 'users'],
                ['label' => 'Chat', 'route' => 'chat.index', 'active' => 'chat.*', 'icon' => 'chat'],
            ],
            UserRole::LECTURER => [
                ['label' => 'Dashboard', 'route' => 'lecturer.dashboard', 'active' => 'lecturer.dashboard', 'icon' => 'home'],
                ['label' => 'Pengajuan', 'route' => 'lecturer.requests.index', 'active' => 'lecturer.requests.*', 'icon' => 'inbox'],
                ['label' => 'Bimbingan', 'route' => 'lecturer.teams.index', 'active' => 'lecturer.teams.*', 'icon' => 'users'],
                ['label' => 'Chat', 'route' => 'chat.index', 'active' => 'chat.*', 'icon' => 'chat'],
                ['label' => 'Profil', 'route' => 'lecturer.profile.edit', 'active' => 'lecturer.profile.*', 'icon' => 'user'],
            ],
            UserRole::ADMIN => [],
        };

        $profileRoute = match ($role) {
            UserRole::STUDENT => Route::has('student.profile.edit') ? route('student.profile.edit') : null,
            UserRole::LECTURER => Route::has('lecturer.profile.edit') ? route('lecturer.profile.edit') : null,
            UserRole::ADMIN => null,
        };

        $profileMenuLabel = $role === UserRole::LECTURER ? 'Profil Dosen' : 'Profil Saya';

        $studentAvatarUrl = ($role === UserRole::STUDENT && $authUser?->studentProfile?->photo && Route::has('avatars.show'))
            ? route('avatars.show', $authUser).'?v='.($authUser->studentProfile->updated_at?->timestamp ?? time())
            : null;

        $initials = collect(explode(' ', trim((string) ($authUser?->name ?? 'U'))))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $clampedProfileCompletion = min(100, max(0, $profileCompletion));
        $profileRingRadius = 16;
        $profileRingCircumference = round(2 * M_PI * $profileRingRadius, 2);
        $profileRingOffset = round($profileRingCircumference * (1 - ($clampedProfileCompletion / 100)), 2);
        $isProfileReady = $profileCompletion >= $minProfileCompletion;
    @endphp

    <div
        x-data="{
            mobileDrawerOpen: false,
            sidebarCollapsed: document.documentElement.classList.contains('sidebar-is-collapsed'),
            tooltip: { show: false, label: '', badge: null, top: 0, left: 88 },
            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                this.hideTooltip();
                document.documentElement.classList.toggle('sidebar-is-collapsed', this.sidebarCollapsed);
                try {
                    localStorage.setItem('teammatch.sidebar.collapsed', this.sidebarCollapsed ? '1' : '0');
                } catch (e) {}
            },
            showTooltip(event, label, badge = null) {
                if (!this.sidebarCollapsed) return;
                const rect = event.currentTarget.getBoundingClientRect();
                this.tooltip = {
                    show: true,
                    label: label,
                    badge: badge,
                    top: rect.top + (rect.height / 2),
                    left: rect.right + 14,
                };
            },
            hideTooltip() {
                this.tooltip.show = false;
            },
            handleShortcut(event) {
                if (window.innerWidth < 768) return;
                const tag = event.target?.tagName;
                const isEditable = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || event.target?.isContentEditable;
                if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'b') {
                    event.preventDefault();
                    this.toggleSidebar();
                    return;
                }
                if (!isEditable && !event.ctrlKey && !event.metaKey && !event.altKey && event.key === '[') {
                    event.preventDefault();
                    this.toggleSidebar();
                }
            },
        }"
        @keydown.window="handleShortcut($event)"
        class="flex min-h-screen"
    >
        <!-- Desktop Left Sidebar (Deep Forest Green, collapsible 256px <-> 76px) -->
        <aside
            data-desktop-sidebar
            :class="sidebarCollapsed ? 'w-[76px]' : 'w-64'"
            class="sidebar-surface relative hidden w-64 shrink-0 flex-col border-r border-[#0B331B] text-white transition-[width] duration-200 ease-[cubic-bezier(0.23,1,0.32,1)] md:sticky md:top-0 md:flex md:h-screen"
            aria-label="Navigasi Sidebar"
        >
            <!-- Subtle Micro-Dot Texture Overlay -->
            <div class="sidebar-dots pointer-events-none absolute inset-0 overflow-hidden opacity-75" aria-hidden="true"></div>

            <!-- Logo Header: h-16 matches Topbar exactly -->
            <div
                :class="sidebarCollapsed ? 'justify-center px-0' : 'px-5'"
                class="relative z-10 flex h-16 shrink-0 items-center border-b border-white/10 px-5 transition-all"
            >
                <a
                    href="{{ route('dashboard') }}"
                    @mouseenter="showTooltip($event, 'TeamMatch — Dashboard')"
                    @mouseleave="hideTooltip()"
                    @focus="showTooltip($event, 'TeamMatch — Dashboard')"
                    @blur="hideTooltip()"
                    class="inline-flex shrink-0 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light focus-visible:ring-offset-2 focus-visible:ring-offset-brand-dark"
                >
                    <span data-sidebar-expanded-only x-show="!sidebarCollapsed">
                        <x-brand-logo variant="light" size="sm" />
                    </span>
                    <span x-show="sidebarCollapsed" x-cloak>
                        <x-brand-logo variant="light" size="sm" :icon-only="true" />
                    </span>
                </a>
            </div>

            <!-- Portal / Panel Context Strip -->
            <div
                :class="sidebarCollapsed ? 'flex justify-center px-2.5' : 'px-3'"
                class="relative z-10 shrink-0 px-3 pt-3 pb-1"
            >
                <div
                    @mouseenter="showTooltip($event, @js($roleLabel))"
                    @mouseleave="hideTooltip()"
                    :class="sidebarCollapsed ? 'h-8 w-8 justify-center px-0' : 'justify-between gap-2 px-2.5 py-1.5'"
                    class="flex items-center justify-between gap-2 rounded-lg border border-white/10 bg-white/[0.06] px-2.5 py-1.5"
                >
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-400 ring-2 ring-emerald-400/25" aria-hidden="true"></span>
                        <span data-sidebar-expanded-only x-show="!sidebarCollapsed" class="truncate text-xs font-semibold tracking-wide text-brand-mint">
                            {{ $roleLabel }}
                        </span>
                    </div>
                    <kbd
                        data-sidebar-expanded-only
                        x-show="!sidebarCollapsed"
                        class="hidden rounded border border-white/15 bg-white/[0.06] px-1.5 py-0.5 font-sans text-[10px] font-medium text-brand-light/80 lg:inline-block"
                        title="Pintasan keyboard ciutkan sidebar"
                    >
                        Ctrl+B
                    </kbd>
                </div>
            </div>

            <!-- Grouped Menu List -->
            <nav
                @scroll="hideTooltip()"
                class="scrollbar-sidebar relative z-10 flex-1 space-y-5 overflow-y-auto px-3 py-3.5"
                aria-label="Menu Utama"
            >
                @foreach ($sidebarGroups as $group)
                    <div>
                        <p
                            data-sidebar-expanded-only
                            x-show="!sidebarCollapsed"
                            class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-brand-light/60"
                        >
                            {{ $group['heading'] }}
                        </p>
                        @if (! $loop->first)
                            <div
                                x-show="sidebarCollapsed"
                                x-cloak
                                class="mx-auto mb-2.5 h-px w-7 bg-white/15"
                                aria-hidden="true"
                            ></div>
                        @endif

                        <div class="space-y-1">
                            @foreach ($group['items'] as $item)
                                @php
                                    $routeExists = Route::has($item['route']);
                                    $href = $routeExists ? route($item['route']) : '#';
                                    $isActive = $routeExists && request()->routeIs($item['active']) && ! ($item['key'] === 'my-teams' && request()->routeIs(['teams.explore', 'teams.public.show']));
                                    $badgeCount = ($item['badge'] !== null && $item['badge'] > 0) ? (int) $item['badge'] : null;
                                @endphp
                                <a
                                    href="{{ $href }}"
                                    @if (! $routeExists) aria-disabled="true" title="Tersedia pada fase berikutnya" @endif
                                    @if ($isActive) aria-current="page" @endif
                                    @mouseenter="showTooltip($event, @js($item['label']), {{ $badgeCount ?? 'null' }})"
                                    @mouseleave="hideTooltip()"
                                    @focus="showTooltip($event, @js($item['label']), {{ $badgeCount ?? 'null' }})"
                                    @blur="hideTooltip()"
                                    :class="sidebarCollapsed
                                        ? 'mx-auto h-10 w-10 justify-center px-0'
                                        : 'w-full justify-between gap-2.5 px-3 py-2 {{ $isActive ? 'before:absolute before:inset-y-2 before:left-0 before:w-[3px] before:rounded-r-full before:bg-brand-light' : '' }}'"
                                    class="group relative flex items-center rounded-xl text-[13.5px] transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light focus-visible:ring-offset-2 focus-visible:ring-offset-brand-dark {{ $isActive ? 'bg-brand-primary font-semibold text-white shadow-xs ring-1 ring-inset ring-white/15' : ($routeExists ? 'font-medium text-emerald-50/85 hover:bg-white/[0.09] hover:text-white active:scale-[0.99]' : 'font-medium text-emerald-200/40') }}"
                                >
                                    <span class="flex min-w-0 items-center" :class="sidebarCollapsed ? '' : 'gap-2.5'">
                                        <x-nav-icon
                                            :name="$item['icon']"
                                            class="transition-colors duration-150 {{ $isActive ? 'text-white' : 'text-brand-light/75 group-hover:text-brand-light' }}"
                                        />
                                        <span data-sidebar-expanded-only x-show="!sidebarCollapsed" class="truncate">
                                            {{ $item['label'] }}
                                        </span>
                                    </span>

                                    @if ($badgeCount !== null)
                                        <span
                                            data-sidebar-expanded-only
                                            x-show="!sidebarCollapsed"
                                            class="rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none tabular-nums {{ $isActive ? 'bg-white text-brand-dark' : 'bg-brand-light text-brand-dark' }}"
                                        >
                                            {{ $badgeCount }}
                                        </span>
                                        <span
                                            x-show="sidebarCollapsed"
                                            x-cloak
                                            class="absolute -top-1 -right-1 flex h-[18px] min-w-[18px] items-center justify-center rounded-full px-1 text-[10px] font-bold leading-none tabular-nums shadow-xs {{ $isActive ? 'bg-white text-brand-dark' : 'bg-brand-light text-brand-dark' }}"
                                        >
                                            {{ $badgeCount > 99 ? '99+' : $badgeCount }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <!-- Adaptive Sidebar Footer -->
            @if ($role === UserRole::STUDENT)
                @php
                    $profileTooltipText = 'Kelengkapan Profil: '.$profileCompletion.'% ('.($isProfileReady ? 'Siap Tanding' : 'Lengkapi minimal '.$minProfileCompletion.'%').')';
                @endphp
                <div class="relative z-10 border-t border-white/10 p-3">
                    <!-- Expanded Student Profile Card -->
                    <a
                        data-sidebar-expanded-only
                        x-show="!sidebarCollapsed"
                        href="{{ Route::has('student.profile.edit') ? route('student.profile.edit') : '#' }}"
                        class="group block rounded-xl border p-3 transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light focus-visible:ring-offset-2 focus-visible:ring-offset-brand-dark {{ $isProfileReady ? 'border-white/15 bg-white/[0.08] hover:border-brand-light/35 hover:bg-white/[0.12]' : 'border-amber-400/45 bg-amber-500/15 hover:border-amber-300/65 hover:bg-amber-500/20' }}"
                    >
                        <div class="flex items-center justify-between text-xs font-semibold">
                            <span class="{{ $isProfileReady ? 'text-white' : 'text-amber-100' }}">
                                Kelengkapan Profil
                            </span>
                            <span class="tabular-nums {{ $isProfileReady ? 'text-emerald-300' : 'text-amber-200' }}">
                                {{ $profileCompletion }}%
                            </span>
                        </div>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-black/25">
                            <div
                                class="h-full rounded-full transition-all duration-300 {{ $isProfileReady ? 'bg-emerald-400' : 'bg-amber-400' }}"
                                style="width: {{ $clampedProfileCompletion }}%"
                            ></div>
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <p class="text-[11px] leading-snug {{ $isProfileReady ? 'text-brand-mint/80' : 'text-amber-100/90' }}">
                                @if ($isProfileReady)
                                    Profil siap untuk membuat &amp; bergabung tim.
                                @else
                                    Lengkapi hingga {{ $minProfileCompletion }}% agar bisa bergabung tim.
                                @endif
                            </p>
                            <span class="shrink-0 text-xs text-brand-light transition-transform duration-150 group-hover:translate-x-0.5" aria-hidden="true">&rarr;</span>
                        </div>
                    </a>

                    <!-- Collapsed Student Circular Progress Ring -->
                    <a
                        x-show="sidebarCollapsed"
                        x-cloak
                        href="{{ Route::has('student.profile.edit') ? route('student.profile.edit') : '#' }}"
                        aria-label="{{ $profileTooltipText }}"
                        @mouseenter="showTooltip($event, @js($profileTooltipText))"
                        @mouseleave="hideTooltip()"
                        @focus="showTooltip($event, @js($profileTooltipText))"
                        @blur="hideTooltip()"
                        class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light"
                    >
                        <div class="relative flex h-10 w-10 items-center justify-center">
                            <svg class="h-10 w-10 -rotate-90" viewBox="0 0 40 40" aria-hidden="true">
                                <circle cx="20" cy="20" r="{{ $profileRingRadius }}" fill="none" stroke="rgba(255,255,255,0.16)" stroke-width="3.2" />
                                <circle
                                    cx="20"
                                    cy="20"
                                    r="{{ $profileRingRadius }}"
                                    fill="none"
                                    stroke="{{ $isProfileReady ? '#4ADE80' : '#FBBF24' }}"
                                    stroke-width="3.2"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ $profileRingCircumference }}"
                                    stroke-dashoffset="{{ $profileRingOffset }}"
                                />
                            </svg>
                            <span class="absolute text-[10px] font-bold tabular-nums text-white">
                                {{ $profileCompletion }}%
                            </span>
                        </div>
                    </a>
                </div>
            @else
                @php
                    $userFooterTooltip = ($authUser?->name ?? 'Pengguna').' · '.$roleLabel;
                @endphp
                <div class="relative z-10 border-t border-white/10 p-3">
                    @if ($profileRoute)
                        <a
                            data-sidebar-expanded-only
                            x-show="!sidebarCollapsed"
                            href="{{ $profileRoute }}"
                            class="flex items-center gap-2.5 rounded-xl border border-white/10 bg-white/[0.06] px-2.5 py-2 transition-colors hover:border-brand-light/30 hover:bg-white/[0.11] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light"
                        >
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-light text-xs font-bold text-brand-dark">
                                {{ $initials }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-white">{{ $authUser?->name }}</p>
                                <p class="truncate text-[11px] text-brand-mint/70">{{ $authUser?->email }}</p>
                            </div>
                        </a>
                        <a
                            x-show="sidebarCollapsed"
                            x-cloak
                            href="{{ $profileRoute }}"
                            aria-label="{{ $userFooterTooltip }}"
                            @mouseenter="showTooltip($event, @js($userFooterTooltip))"
                            @mouseleave="hideTooltip()"
                            @focus="showTooltip($event, @js($userFooterTooltip))"
                            @blur="hideTooltip()"
                            class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-brand-light text-xs font-bold text-brand-dark shadow-xs transition-transform hover:scale-105 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light"
                        >
                            {{ $initials }}
                        </a>
                    @else
                        <div
                            data-sidebar-expanded-only
                            x-show="!sidebarCollapsed"
                            class="flex items-center gap-2.5 rounded-xl border border-white/10 bg-white/[0.06] px-2.5 py-2"
                        >
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-light text-xs font-bold text-brand-dark">
                                {{ $initials }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-white">{{ $authUser?->name }}</p>
                                <p class="truncate text-[11px] text-brand-mint/70">{{ $authUser?->email }}</p>
                            </div>
                        </div>
                        <div
                            x-show="sidebarCollapsed"
                            x-cloak
                            @mouseenter="showTooltip($event, @js($userFooterTooltip))"
                            @mouseleave="hideTooltip()"
                            class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-brand-light text-xs font-bold text-brand-dark shadow-xs"
                        >
                            {{ $initials }}
                        </div>
                    @endif
                </div>
            @endif
        </aside>

        <!-- Floating Tooltip for Collapsed Mini Sidebar (Rendered Outside Scroll Container) -->
        <div
            x-show="sidebarCollapsed && tooltip.show"
            x-cloak
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0 -translate-x-1"
            x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            :style="`top: ${tooltip.top}px; left: ${tooltip.left}px; transform: translateY(-50%);`"
            class="pointer-events-none fixed z-50 hidden items-center gap-2 rounded-lg border border-white/15 bg-[#0B2E19] px-3 py-1.5 text-xs font-semibold text-white shadow-xl md:inline-flex"
            role="tooltip"
        >
            <span class="absolute -left-1.5 top-1/2 h-2.5 w-2.5 -translate-y-1/2 rotate-45 border-b border-l border-white/15 bg-[#0B2E19]" aria-hidden="true"></span>
            <span x-text="tooltip.label" class="whitespace-nowrap"></span>
            <span
                x-show="tooltip.badge !== null && tooltip.badge > 0"
                x-text="tooltip.badge"
                class="rounded-full bg-brand-light px-1.5 py-0.5 text-[11px] font-bold leading-none tabular-nums text-brand-dark"
            ></span>
        </div>

        <!-- Mobile Slide-Over Drawer (Deep Forest Green, Matching Desktop Sidebar) -->
        <div
            x-show="mobileDrawerOpen"
            x-cloak
            @keydown.escape.window="mobileDrawerOpen = false"
            class="fixed inset-0 z-50 flex md:hidden"
            role="dialog"
            aria-modal="true"
            aria-label="Menu Navigasi Mobile"
        >
            <div
                x-show="mobileDrawerOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="mobileDrawerOpen = false"
                class="fixed inset-0 bg-slate-950/50 backdrop-blur-[1px]"
            ></div>

            <div
                x-show="mobileDrawerOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="sidebar-surface relative flex w-72 max-w-[82vw] flex-col text-white shadow-2xl"
            >
                <div class="sidebar-dots pointer-events-none absolute inset-0 overflow-hidden opacity-75" aria-hidden="true"></div>

                <div class="relative z-10 flex h-16 shrink-0 items-center justify-between border-b border-white/10 px-4">
                    <a
                        href="{{ route('dashboard') }}"
                        @click="mobileDrawerOpen = false"
                        class="inline-flex rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light"
                    >
                        <x-brand-logo variant="light" size="sm" />
                    </a>
                    <button
                        type="button"
                        @click="mobileDrawerOpen = false"
                        aria-label="Tutup menu"
                        class="cursor-pointer rounded-lg p-1.5 text-brand-mint transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="relative z-10 shrink-0 px-3 pt-3 pb-1">
                    <div class="flex items-center gap-2 rounded-lg border border-white/10 bg-white/[0.06] px-2.5 py-1.5">
                        <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-400 ring-2 ring-emerald-400/25" aria-hidden="true"></span>
                        <span class="text-xs font-semibold tracking-wide text-brand-mint">{{ $roleLabel }}</span>
                    </div>
                </div>

                <nav class="scrollbar-sidebar relative z-10 flex-1 space-y-5 overflow-y-auto px-3 py-3.5" aria-label="Menu Mobile">
                    @foreach ($sidebarGroups as $group)
                        <div>
                            <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-brand-light/60">
                                {{ $group['heading'] }}
                            </p>
                            <div class="space-y-1">
                                @foreach ($group['items'] as $item)
                                    @php
                                        $routeExists = Route::has($item['route']);
                                        $href = $routeExists ? route($item['route']) : '#';
                                        $isActive = $routeExists && request()->routeIs($item['active']) && ! ($item['key'] === 'my-teams' && request()->routeIs(['teams.explore', 'teams.public.show']));
                                    @endphp
                                    <a
                                        href="{{ $href }}"
                                        @click="mobileDrawerOpen = false"
                                        @if ($isActive) aria-current="page" @endif
                                        class="relative flex items-center justify-between gap-2.5 rounded-xl px-3 py-2 text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-light {{ $isActive ? 'bg-brand-primary font-semibold text-white shadow-xs ring-1 ring-inset ring-white/15 before:absolute before:inset-y-2 before:left-0 before:w-[3px] before:rounded-r-full before:bg-brand-light' : ($routeExists ? 'font-medium text-emerald-50/85 hover:bg-white/[0.09] hover:text-white' : 'font-medium text-emerald-200/40') }}"
                                    >
                                        <span class="flex min-w-0 items-center gap-2.5">
                                            <x-nav-icon
                                                :name="$item['icon']"
                                                class="{{ $isActive ? 'text-white' : 'text-brand-light/75' }}"
                                            />
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </span>
                                        @if ($item['badge'] !== null && $item['badge'] > 0)
                                            <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none tabular-nums {{ $isActive ? 'bg-white text-brand-dark' : 'bg-brand-light text-brand-dark' }}">
                                                {{ $item['badge'] }}
                                            </span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>

                <div class="relative z-10 border-t border-white/10 p-3">
                    @if ($role === UserRole::STUDENT)
                        <a
                            href="{{ Route::has('student.profile.edit') ? route('student.profile.edit') : '#' }}"
                            @click="mobileDrawerOpen = false"
                            class="block rounded-xl border p-3 transition-colors {{ $isProfileReady ? 'border-white/15 bg-white/[0.08] hover:bg-white/[0.12]' : 'border-amber-400/45 bg-amber-500/15 hover:bg-amber-500/20' }}"
                        >
                            <div class="flex items-center justify-between text-xs font-semibold">
                                <span class="{{ $isProfileReady ? 'text-white' : 'text-amber-100' }}">Kelengkapan Profil</span>
                                <span class="tabular-nums {{ $isProfileReady ? 'text-emerald-300' : 'text-amber-200' }}">{{ $profileCompletion }}%</span>
                            </div>
                            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-black/25">
                                <div
                                    class="h-full rounded-full {{ $isProfileReady ? 'bg-emerald-400' : 'bg-amber-400' }}"
                                    style="width: {{ $clampedProfileCompletion }}%"
                                ></div>
                            </div>
                        </a>
                    @else
                        <div class="flex items-center gap-2.5 rounded-xl border border-white/10 bg-white/[0.06] px-2.5 py-2">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-light text-xs font-bold text-brand-dark">
                                {{ $initials }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-white">{{ $authUser?->name }}</p>
                                <p class="truncate text-[11px] text-brand-mint/70">{{ $authUser?->email }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Main Column -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Solid Clean Topbar (h-16, aligned with Sidebar) -->
            <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-border-subtle bg-white px-4 sm:px-6">
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <!-- Mobile Drawer Trigger -->
                    <button
                        type="button"
                        @click="mobileDrawerOpen = true"
                        aria-label="Buka menu navigasi"
                        class="inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-border-subtle bg-white text-ink-secondary transition-colors hover:bg-slate-50 hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary md:hidden"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>

                    <!-- Desktop Sidebar Rail Trigger (Integrated PanelLeft Toggle) -->
                    <button
                        type="button"
                        @click="toggleSidebar()"
                        :aria-expanded="(!sidebarCollapsed).toString()"
                        :aria-label="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
                        :title="sidebarCollapsed ? 'Perluas sidebar (Ctrl+B)' : 'Ciutkan sidebar (Ctrl+B)'"
                        class="hidden h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-ink-secondary transition-colors duration-150 hover:bg-slate-100 hover:text-brand-dark active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary md:inline-flex"
                    >
                        <svg x-show="!sidebarCollapsed" class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2.5" />
                            <path d="M9 4v16" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m15.5 9.5-2.5 2.5 2.5 2.5" />
                        </svg>
                        <svg x-show="sidebarCollapsed" x-cloak class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2.5" />
                            <path d="M9 4v16" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m13.5 9.5 2.5 2.5-2.5 2.5" />
                        </svg>
                    </button>

                    <span class="hidden h-4 w-px shrink-0 bg-border-subtle md:block" aria-hidden="true"></span>

                    <div class="min-w-0 flex-1">
                        @hasSection('breadcrumbs')
                            @yield('breadcrumbs')
                        @else
                            <x-breadcrumb :fallback="trim($__env->yieldContent('breadcrumb', 'Dashboard'))" />
                        @endif
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <!-- Notification Dropdown (Real-Time Reverb private-user.{id}) -->
                    <div
                        x-data="{
                            open: false,
                            userId: {{ (int) ($authUser?->id ?? 0) }},
                            unreadCount: {{ (int) $unreadNotificationsCount }},
                            items: @js($initialTopbarNotifications),
                            init() {
                                if (window.Echo && this.userId > 0) {
                                    window.Echo.private('user.' + this.userId)
                                        .listen('NotificationCreated', (event) => {
                                            if (typeof event?.unread_count === 'number') {
                                                this.unreadCount = event.unread_count;
                                            } else {
                                                this.unreadCount += 1;
                                            }
                                            if (!event?.id) return;
                                            const safeUrl = (typeof event.url === 'string' && event.url.startsWith('/')) ? event.url : null;
                                            const newItem = {
                                                id: event.id,
                                                title: event.title ?? 'Notifikasi Baru',
                                                message: event.message ?? '',
                                                unread: true,
                                                url: safeUrl,
                                                read_url: '/notifications/' + event.id + '/read',
                                                created_at_human: event.created_at_human ?? 'Baru saja',
                                            };
                                            this.items = [newItem, ...this.items.filter(i => Number(i.id) !== Number(event.id))].slice(0, 5);
                                        });
                                }
                            }
                        }"
                        class="relative"
                    >
                        <button
                            type="button"
                            @click="open = !open"
                            @click.outside="open = false"
                            aria-label="Notifikasi"
                            class="relative inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-border-subtle bg-white text-ink-secondary transition-colors hover:bg-slate-50 hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                        >
                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                            </svg>
                            <span
                                x-show="unreadCount > 0"
                                x-cloak
                                class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"
                            ></span>
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-80 max-w-[90vw] origin-top-right overflow-hidden rounded-xl border border-border-subtle bg-white shadow-lg"
                        >
                            <div class="flex items-center justify-between border-b border-border-subtle px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <h2 class="text-xs font-bold text-ink-primary">Notifikasi</h2>
                                    <span
                                        x-show="unreadCount > 0"
                                        x-cloak
                                        class="rounded-full bg-brand-mint px-2 py-0.5 text-[10px] font-bold tabular-nums text-brand-dark"
                                    >
                                        <span x-text="unreadCount"></span> baru
                                    </span>
                                </div>
                                @if (Route::has('notifications.read-all'))
                                    <form x-show="unreadCount > 0" x-cloak method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button type="submit" class="cursor-pointer text-[11px] font-semibold text-brand-dark hover:underline">
                                            Tandai semua
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div x-show="items.length === 0" class="px-4 py-8 text-center text-xs text-ink-secondary">
                                Belum ada notifikasi baru saat ini.
                            </div>

                            <div x-show="items.length > 0" class="max-h-80 divide-y divide-border-subtle overflow-y-auto">
                                <template x-for="notif in items" :key="notif.id">
                                    <div class="px-4 py-3 transition-colors hover:bg-slate-50" :class="notif.unread ? 'bg-brand-mint/20' : 'bg-white'">
                                        <form method="POST" :action="notif.read_url">
                                            @csrf
                                            <template x-if="notif.url">
                                                <input type="hidden" name="follow" value="1">
                                            </template>
                                            <button type="submit" class="w-full cursor-pointer text-left">
                                                <div class="flex items-start gap-2.5">
                                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full" :class="notif.unread ? 'bg-brand-primary' : 'bg-slate-300'"></span>
                                                    <div class="min-w-0 flex-1">
                                                        <p class="truncate text-xs font-semibold text-ink-primary" x-text="notif.title"></p>
                                                        <p class="mt-0.5 line-clamp-2 text-[11px] leading-relaxed text-ink-secondary" x-text="notif.message"></p>
                                                        <p class="mt-1 text-[10px] font-medium tabular-nums text-slate-400" x-text="notif.created_at_human"></p>
                                                    </div>
                                                </div>
                                            </button>
                                        </form>
                                    </div>
                                </template>
                            </div>

                            @if (Route::has('notifications.index'))
                                <div class="border-t border-border-subtle bg-slate-50/75 px-4 py-2.5 text-center">
                                    <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-brand-dark hover:underline">
                                        Lihat Semua Notifikasi &rarr;
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- User Avatar & Account Dropdown -->
                    <div x-data="{ open: false }" class="relative">
                        <button
                            type="button"
                            @click="open = !open"
                            @click.outside="open = false"
                            class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-lg border border-border-subtle bg-white py-1 pr-2.5 pl-1.5 text-left transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                        >
                            @if ($studentAvatarUrl)
                                <img
                                    src="{{ $studentAvatarUrl }}"
                                    alt="{{ $authUser?->name }}"
                                    class="h-6 w-6 rounded-md object-cover"
                                >
                            @else
                                <span class="flex h-6 w-6 items-center justify-center rounded-md bg-brand-mint text-[11px] font-bold text-brand-dark">
                                    {{ $initials }}
                                </span>
                            @endif
                            <span class="hidden max-w-[160px] truncate text-xs font-semibold text-ink-primary sm:block lg:max-w-[220px]">
                                {{ $authUser?->name }}
                            </span>
                            <svg class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-56 origin-top-right rounded-xl border border-border-subtle bg-white p-1.5 shadow-lg"
                        >
                            <div class="border-b border-border-subtle px-3 py-2">
                                <p class="truncate text-xs font-semibold text-ink-primary">{{ $authUser?->name }}</p>
                                <p class="truncate text-[11px] text-ink-secondary">{{ $authUser?->email }}</p>
                            </div>

                            <div class="py-1">
                                @if ($profileRoute)
                                    <a
                                        href="{{ $profileRoute }}"
                                        class="block rounded-lg px-3 py-2 text-xs font-medium text-ink-primary transition-colors hover:bg-slate-50"
                                    >
                                        {{ $profileMenuLabel }}
                                    </a>
                                @endif
                                <a
                                    href="{{ route('landing') }}"
                                    class="block rounded-lg px-3 py-2 text-xs font-medium text-ink-primary transition-colors hover:bg-slate-50"
                                >
                                    Kembali ke Landing Page
                                </a>
                            </div>

                            <div class="border-t border-border-subtle pt-1">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-xs font-semibold text-red-600 transition-colors hover:bg-red-50"
                                    >
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Global Flash Toast -->
            <x-toast />

            <!-- Page Body -->
            <main class="min-w-0 flex-1 overflow-x-clip px-4 py-6 sm:px-6 lg:px-8 {{ count($mobileBottomItems) > 0 ? 'pb-24 md:pb-8' : '' }}">
                <div class="mx-auto max-w-7xl">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Mobile Bottom Navigation Bar (Student & Lecturer) -->
    @if (count($mobileBottomItems) > 0)
        <nav
            aria-label="Navigasi Bawah Mobile"
            class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-border-subtle bg-white px-1 py-1 md:hidden"
        >
            @foreach ($mobileBottomItems as $item)
                @php
                    $routeExists = Route::has($item['route']);
                    $href = $routeExists ? route($item['route']) : '#';
                    $isActive = $routeExists && request()->routeIs($item['active']) && ! ($item['route'] === 'teams.my' && request()->routeIs(['teams.explore', 'teams.public.show']));
                @endphp
                <a
                    href="{{ $href }}"
                    @if ($isActive) aria-current="page" @endif
                    class="flex min-h-[48px] flex-col items-center justify-center gap-1 rounded-lg px-1 py-1 text-[11px] transition-colors {{ $isActive ? 'bg-brand-mint/60 font-semibold text-brand-dark' : ($routeExists ? 'font-medium text-ink-secondary hover:text-ink-primary' : 'font-medium text-slate-400') }}"
                >
                    <x-nav-icon
                        :name="$item['icon']"
                        class="h-5 w-5 {{ $isActive ? 'text-brand-primary' : '' }}"
                    />
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    @endif
</body>
</html>
