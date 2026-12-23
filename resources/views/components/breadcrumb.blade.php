@props([
    'items' => null,
    'fallback' => 'Dashboard',
])

@php
    use App\Enums\UserRole;
    use Illuminate\Support\Facades\Route;

    $authUser = auth()->user();
    $role = $authUser?->role ?? UserRole::STUDENT;

    $dashboardRouteName = match ($role) {
        UserRole::ADMIN => 'admin.dashboard',
        UserRole::LECTURER => 'lecturer.dashboard',
        UserRole::STUDENT => 'student.dashboard',
    };

    $dashboardUrl = Route::has($dashboardRouteName) ? route($dashboardRouteName) : route('dashboard');

    $resolvedItems = [];

    if (is_array($items) && count($items) > 0) {
        $resolvedItems = array_values($items);
    } else {
        $isDashboardRoute = request()->routeIs($dashboardRouteName);
        $cleanFallback = trim((string) $fallback);

        if ($isDashboardRoute) {
            $resolvedItems = [
                ['label' => $cleanFallback !== '' ? $cleanFallback : 'Dashboard', 'url' => null],
            ];
        } else {
            $resolvedItems[] = ['label' => 'Dashboard', 'url' => $dashboardUrl];

            $segmentRouteMap = [
                'Manajemen Kompetisi' => 'admin.competitions.index',
                'Pengawasan Tim' => 'admin.teams.index',
                'Manajemen Pengguna' => 'admin.users.index',
                'Data Master' => 'admin.master.index',
                'Data Master (Keahlian & Minat)' => 'admin.master.index',
                'Riwayat Aktivitas' => 'admin.activity-logs.index',
                'Riwayat Aktivitas (Audit Log)' => 'admin.activity-logs.index',
                'Kompetisi' => 'competitions.index',
                'Cari Tim' => 'teams.explore',
                'Tim Saya' => 'teams.my',
                'Rekrutmen' => 'recruitment.index',
                'Chat Tim' => 'chat.index',
                'Profil Saya' => 'student.profile.edit',
                'Tim Bimbingan' => 'lecturer.teams.index',
                'Pengajuan Bimbingan' => 'lecturer.requests.index',
                'Profil Dosen Pembimbing' => 'lecturer.profile.edit',
                'Notifikasi' => 'notifications.index',
            ];

            $segments = array_values(array_filter(
                array_map('trim', explode('/', $cleanFallback)),
                static fn (string $seg): bool => $seg !== ''
            ));

            if ($segments === []) {
                $segments = ['Halaman'];
            }

            $lastIndex = count($segments) - 1;
            foreach ($segments as $index => $segment) {
                $isLast = $index === $lastIndex;
                $url = null;

                if (! $isLast && isset($segmentRouteMap[$segment]) && Route::has($segmentRouteMap[$segment])) {
                    $url = route($segmentRouteMap[$segment]);
                }

                $resolvedItems[] = [
                    'label' => $segment,
                    'url' => $url,
                ];
            }
        }
    }

    $totalItems = count($resolvedItems);
@endphp

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'flex min-w-0 items-center']) }}>
    <ol class="flex min-w-0 items-center gap-1.5 text-[13px] leading-none">
        @foreach ($resolvedItems as $index => $crumb)
            @php
                $isLast = $index === $totalItems - 1;
                $hasUrl = ! $isLast && ! empty($crumb['url']);
                $hideRootOnSmall = $totalItems >= 3 && $index === 0;
            @endphp

            <li class="{{ $hideRootOnSmall ? 'hidden sm:inline-flex' : 'inline-flex' }} min-w-0 items-center gap-1.5">
                @if ($index > 0)
                    <svg
                        class="{{ $totalItems >= 3 && $index === 1 ? 'hidden sm:block' : 'block' }} h-3.5 w-3.5 shrink-0 text-slate-300"
                        viewBox="0 0 20 20"
                        fill="currentColor"
                        aria-hidden="true"
                    >
                        <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                @endif

                @if ($isLast)
                    <span
                        aria-current="page"
                        class="truncate font-semibold text-ink-primary"
                        title="{{ $crumb['label'] }}"
                    >
                        {{ $crumb['label'] }}
                    </span>
                @elseif ($hasUrl)
                    <a
                        href="{{ $crumb['url'] }}"
                        class="max-w-[140px] truncate rounded-md px-1 py-1 font-medium text-ink-secondary transition-colors hover:bg-slate-100 hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary sm:max-w-[200px]"
                        title="{{ $crumb['label'] }}"
                    >
                        {{ $crumb['label'] }}
                    </a>
                @else
                    <span
                        class="max-w-[140px] truncate font-medium text-ink-secondary sm:max-w-[200px]"
                        title="{{ $crumb['label'] }}"
                    >
                        {{ $crumb['label'] }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
