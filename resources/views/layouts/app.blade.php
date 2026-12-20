<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — TeamMatch')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="alternate icon" type="image/png" href="{{ asset('images/logo-teammatch.png') }}">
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
    @endphp

    <div x-data="{ mobileDrawerOpen: false }" class="flex min-h-screen">
        <!-- Desktop Left Sidebar (w-64, aligned h-16 header) -->
        <aside
            class="hidden w-64 shrink-0 flex-col border-r border-border-subtle bg-white md:sticky md:top-0 md:flex md:h-screen"
            aria-label="Navigasi Sidebar"
        >
            <!-- Logo Header: h-16 matches Topbar exactly -->
            <div class="flex h-16 shrink-0 items-center border-b border-border-subtle px-5">
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex shrink-0 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                >
                    <x-brand-logo size="sm" />
                </a>
            </div>

            <!-- Portal / Panel Context Strip -->
            <div class="flex shrink-0 items-center gap-2 border-b border-border-subtle bg-slate-50/70 px-5 py-2">
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-brand-primary" aria-hidden="true"></span>
                <span class="text-[11px] font-semibold tracking-wide text-ink-secondary">{{ $roleLabel }}</span>
            </div>

            <!-- Grouped Menu List -->
            <nav class="scrollbar-thin flex-1 space-y-5 overflow-y-auto px-3 py-4" aria-label="Menu Utama">
                @foreach ($sidebarGroups as $group)
                    <div>
                        <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ $group['heading'] }}
                        </p>
                        <div class="space-y-0.5">
                            @foreach ($group['items'] as $item)
                                @php
                                    $routeExists = Route::has($item['route']);
                                    $href = $routeExists ? route($item['route']) : '#';
                                    $isActive = $routeExists && request()->routeIs($item['active']) && ! ($item['key'] === 'my-teams' && request()->routeIs(['teams.explore', 'teams.public.show']));
                                @endphp
                                <a
                                    href="{{ $href }}"
                                    @if (! $routeExists) aria-disabled="true" title="Tersedia pada fase berikutnya" @endif
                                    @if ($isActive) aria-current="page" @endif
                                    class="group relative flex items-center justify-between gap-2.5 rounded-lg px-3 py-2 text-[13.5px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary {{ $isActive ? 'bg-brand-mint/70 font-semibold text-brand-dark before:absolute before:inset-y-1.5 before:left-0 before:w-[3px] before:rounded-r-full before:bg-brand-primary' : ($routeExists ? 'font-medium text-ink-secondary hover:bg-slate-50 hover:text-ink-primary' : 'font-medium text-slate-400') }}"
                                >
                                    <span class="flex min-w-0 items-center gap-2.5">
                                        @switch($item['icon'])
                                            @case('home')
                                                <svg class="h-[18px] w-[18px] shrink-0 {{ $isActive ? 'text-brand-primary' : 'text-slate-400 group-hover:text-ink-secondary' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955a1.126 1.126 0 0 1 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" /></svg>
                                                @break
                                            @case('trophy')
                                                <svg class="h-[18px] w-[18px] shrink-0 {{ $isActive ? 'text-brand-primary' : 'text-slate-400 group-hover:text-ink-secondary' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" /></svg>
                                                @break
                                            @case('search')
                                                <svg class="h-[18px] w-[18px] shrink-0 {{ $isActive ? 'text-brand-primary' : 'text-slate-400 group-hover:text-ink-secondary' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                                                @break
                                            @case('users')
                                                <svg class="h-[18px] w-[18px] shrink-0 {{ $isActive ? 'text-brand-primary' : 'text-slate-400 group-hover:text-ink-secondary' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" /></svg>
                                                @break
                                            @case('inbox')
                                                <svg class="h-[18px] w-[18px] shrink-0 {{ $isActive ? 'text-brand-primary' : 'text-slate-400 group-hover:text-ink-secondary' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z" /></svg>
                                                @break
                                            @case('chat')
                                                <svg class="h-[18px] w-[18px] shrink-0 {{ $isActive ? 'text-brand-primary' : 'text-slate-400 group-hover:text-ink-secondary' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" /></svg>
                                                @break
                                            @case('user')
                                                <svg class="h-[18px] w-[18px] shrink-0 {{ $isActive ? 'text-brand-primary' : 'text-slate-400 group-hover:text-ink-secondary' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
                                                @break
                                            @case('user-group')
                                                <svg class="h-[18px] w-[18px] shrink-0 {{ $isActive ? 'text-brand-primary' : 'text-slate-400 group-hover:text-ink-secondary' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                                                @break
                                            @case('layers')
                                                <svg class="h-[18px] w-[18px] shrink-0 {{ $isActive ? 'text-brand-primary' : 'text-slate-400 group-hover:text-ink-secondary' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" /></svg>
                                                @break
                                            @case('shield')
                                                <svg class="h-[18px] w-[18px] shrink-0 {{ $isActive ? 'text-brand-primary' : 'text-slate-400 group-hover:text-ink-secondary' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" /></svg>
                                                @break
                                        @endswitch
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>

                                    @if ($item['badge'] !== null && $item['badge'] > 0)
                                        <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none tabular-nums {{ $isActive ? 'bg-brand-primary text-white' : 'bg-brand-mint text-brand-dark' }}">
                                            {{ $item['badge'] }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <!-- Sidebar Footer -->
            @if ($role === UserRole::STUDENT)
                <div class="border-t border-border-subtle p-3.5">
                    <a
                        href="{{ Route::has('student.profile.edit') ? route('student.profile.edit') : '#' }}"
                        class="block rounded-lg border p-3 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary {{ $profileCompletion >= $minProfileCompletion ? 'border-border-subtle bg-slate-50/80 hover:bg-slate-100/70' : 'border-amber-200 bg-amber-50/80 hover:bg-amber-50' }}"
                    >
                        <div class="flex items-center justify-between text-xs font-semibold">
                            <span class="{{ $profileCompletion >= $minProfileCompletion ? 'text-ink-primary' : 'text-amber-900' }}">
                                Kelengkapan Profil
                            </span>
                            <span class="tabular-nums {{ $profileCompletion >= $minProfileCompletion ? 'text-brand-dark' : 'text-amber-700' }}">
                                {{ $profileCompletion }}%
                            </span>
                        </div>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200/80">
                            <div
                                class="h-full rounded-full transition-all {{ $profileCompletion >= $minProfileCompletion ? 'bg-brand-primary' : 'bg-amber-500' }}"
                                style="width: {{ min(100, max(0, $profileCompletion)) }}%"
                            ></div>
                        </div>
                        <p class="mt-2 text-[11px] leading-snug {{ $profileCompletion >= $minProfileCompletion ? 'text-ink-secondary' : 'text-amber-800' }}">
                            @if ($profileCompletion >= $minProfileCompletion)
                                Profil siap untuk membuat &amp; bergabung tim.
                            @else
                                Lengkapi hingga {{ $minProfileCompletion }}% agar bisa bergabung tim.
                            @endif
                        </p>
                    </a>
                </div>
            @else
                <div class="border-t border-border-subtle px-4 py-3">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-mint text-xs font-bold text-brand-dark">
                            {{ $initials }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-ink-primary">{{ $authUser?->name }}</p>
                            <p class="truncate text-[11px] text-ink-secondary">{{ $authUser?->email }}</p>
                        </div>
                    </div>
                </div>
            @endif
        </aside>

        <!-- Mobile Slide-Over Drawer -->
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
                class="fixed inset-0 bg-slate-900/45"
            ></div>

            <div
                x-show="mobileDrawerOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="relative flex w-72 max-w-[82vw] flex-col bg-white shadow-xl"
            >
                <div class="flex h-16 shrink-0 items-center justify-between border-b border-border-subtle px-4">
                    <x-brand-logo size="sm" />
                    <button
                        type="button"
                        @click="mobileDrawerOpen = false"
                        aria-label="Tutup menu"
                        class="rounded-lg p-1.5 text-ink-secondary transition-colors hover:bg-slate-100 hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex shrink-0 items-center gap-2 border-b border-border-subtle bg-slate-50/70 px-4 py-2">
                    <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-brand-primary" aria-hidden="true"></span>
                    <span class="text-[11px] font-semibold tracking-wide text-ink-secondary">{{ $roleLabel }}</span>
                </div>

                <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
                    @foreach ($sidebarGroups as $group)
                        <div>
                            <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                {{ $group['heading'] }}
                            </p>
                            <div class="space-y-0.5">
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
                                        class="flex items-center justify-between rounded-lg px-3 py-2 text-sm transition-colors {{ $isActive ? 'bg-brand-mint/70 font-semibold text-brand-dark' : ($routeExists ? 'font-medium text-ink-secondary hover:bg-slate-50 hover:text-ink-primary' : 'font-medium text-slate-400') }}"
                                    >
                                        <span>{{ $item['label'] }}</span>
                                        @if ($item['badge'] !== null && $item['badge'] > 0)
                                            <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none tabular-nums {{ $isActive ? 'bg-brand-primary text-white' : 'bg-brand-mint text-brand-dark' }}">
                                                {{ $item['badge'] }}
                                            </span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>

                <div class="border-t border-border-subtle px-4 py-3">
                    <p class="truncate text-xs font-semibold text-ink-primary">{{ $authUser?->name }}</p>
                    <p class="truncate text-[11px] text-ink-secondary">{{ $authUser?->email }}</p>
                </div>
            </div>
        </div>

        <!-- Main Column -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Solid Clean Topbar (h-16, aligned with Sidebar) -->
            <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-border-subtle bg-white px-4 sm:px-6">
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <button
                        type="button"
                        @click="mobileDrawerOpen = true"
                        aria-label="Buka menu navigasi"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-border-subtle bg-white text-ink-secondary transition-colors hover:bg-slate-50 hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary md:hidden"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>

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
                    class="flex min-h-[48px] flex-col items-center justify-center gap-1 rounded-lg px-1 py-1 text-[11px] transition-colors {{ $isActive ? 'font-semibold text-brand-primary' : ($routeExists ? 'font-medium text-ink-secondary' : 'font-medium text-slate-400') }}"
                >
                    @switch($item['icon'])
                        @case('home')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955a1.126 1.126 0 0 1 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" /></svg>
                            @break
                        @case('trophy')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" /></svg>
                            @break
                        @case('search')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                            @break
                        @case('users')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" /></svg>
                            @break
                        @case('inbox')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z" /></svg>
                            @break
                        @case('chat')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" /></svg>
                            @break
                        @case('user')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
                            @break
                    @endswitch
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    @endif
</body>
</html>
