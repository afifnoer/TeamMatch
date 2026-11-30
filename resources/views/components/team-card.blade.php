@props([
    'team',
    'matchScore' => null,
    'reasons' => [],
    'href' => null,
    'actionLabel' => 'Lihat Detail Tim',
])

@php
    $id = data_get($team, 'id');
    $name = data_get($team, 'name');
    $competitionName = data_get($team, 'competition.name', data_get($team, 'competition_name'));
    $activeCount = (int) data_get($team, 'active_members_count', data_get($team, 'members_count', 1));
    $maxMembers = (int) data_get($team, 'max_members', 4);
    $statusValue = data_get($team, 'status', 'OPEN');
    $status = $statusValue instanceof \BackedEnum ? $statusValue->value : (string) $statusValue;
    $roles = collect(data_get($team, 'requirements', []))->map(fn ($item) => is_string($item) ? $item : data_get($item, 'role_name'))->filter()->take(4);
    $skills = collect(data_get($team, 'skills', []))->map(fn ($item) => is_string($item) ? $item : data_get($item, 'name'))->filter()->take(5);

    $scoreInt = $matchScore !== null ? (int) round((float) $matchScore) : null;
    $scoreVariant = match (true) {
        $scoreInt === null => 'neutral',
        $scoreInt >= 75 => 'success',
        $scoreInt >= 50 => 'warning',
        default => 'neutral',
    };

    $statusVariant = match ($status) {
        'OPEN' => 'success',
        'FULL' => 'warning',
        default => 'neutral',
    };
@endphp

<article {{ $attributes->merge(['class' => 'flex flex-col justify-between rounded-2xl border border-border-subtle bg-surface-card p-5 shadow-xs transition duration-150 hover:border-brand-primary/40 hover:shadow-sm']) }}>
    <div>
        <div class="mb-3 flex items-start justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-ink-primary">{{ $name }}</h3>
                @if ($competitionName)
                    <p class="mt-0.5 text-xs text-ink-secondary">{{ $competitionName }}</p>
                @endif
            </div>

            <div class="flex shrink-0 flex-col items-end gap-1">
                @if ($scoreInt !== null)
                    <x-badge :variant="$scoreVariant" class="tabular-nums">
                        Kecocokan {{ $scoreInt }}%
                    </x-badge>
                @else
                    <x-badge :variant="$statusVariant">{{ $status }}</x-badge>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-3 text-xs text-ink-secondary">
            <span class="inline-flex items-center gap-1 font-medium text-ink-primary tabular-nums">
                <svg class="h-4 w-4 text-brand-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                </svg>
                {{ $activeCount }}/{{ $maxMembers }} Anggota
            </span>
        </div>

        @if ($roles->isNotEmpty())
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($roles as $role)
                    <span class="rounded-lg bg-brand-mint/80 px-2.5 py-1 text-xs font-medium text-brand-dark">
                        {{ $role }}
                    </span>
                @endforeach
            </div>
        @endif

        @if ($skills->isNotEmpty())
            <div class="mt-2.5 flex flex-wrap gap-1.5">
                @foreach ($skills as $skill)
                    <span class="rounded-md border border-border-subtle bg-surface-canvas px-2 py-0.5 text-xs text-ink-secondary">
                        {{ $skill }}
                    </span>
                @endforeach
            </div>
        @endif

        @if (! empty($reasons))
            <ul class="mt-3.5 space-y-1 border-t border-border-subtle/80 pt-3 text-xs text-ink-secondary">
                @foreach (array_slice($reasons, 0, 3) as $reason)
                    <li class="flex items-start gap-1.5">
                        <span class="font-bold text-brand-primary" aria-hidden="true">&#10003;</span>
                        <span>{{ $reason }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($href)
        <div class="mt-5">
            <x-button :href="$href" variant="outline" size="sm" class="w-full justify-between">
                <span>{{ $actionLabel }}</span>
                <span aria-hidden="true">&rarr;</span>
            </x-button>
        </div>
    @endif
</article>
