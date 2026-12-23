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
    $maxMembers = max(1, (int) data_get($team, 'max_members', 4));
    $statusValue = data_get($team, 'status', 'OPEN');
    $status = $statusValue instanceof \BackedEnum ? $statusValue->value : (string) $statusValue;
    $roles = collect(data_get($team, 'requirements', []))->map(fn ($item) => is_string($item) ? $item : data_get($item, 'role_name'))->filter()->take(4);
    $skills = collect(data_get($team, 'skills', []))->map(fn ($item) => is_string($item) ? $item : data_get($item, 'name'))->filter()->take(5);

    $fillPercent = min(100, (int) round(($activeCount / $maxMembers) * 100));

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

    $statusLabel = match ($status) {
        'OPEN' => 'Terbuka',
        'FULL' => 'Penuh',
        'CLOSED' => 'Ditutup',
        default => $status,
    };
@endphp

<article {{ $attributes->merge(['class' => 'flex flex-col justify-between rounded-xl border border-border-subtle bg-surface-card p-4 shadow-2xs transition duration-150 hover:border-brand-primary/45 hover:shadow-sm']) }}>
    <div>
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <h3 class="truncate text-sm font-bold text-ink-primary">{{ $name }}</h3>
                @if ($competitionName)
                    <p class="mt-0.5 truncate text-xs text-ink-secondary">{{ $competitionName }}</p>
                @endif
            </div>

            <div class="flex shrink-0 flex-col items-end gap-1">
                @if ($scoreInt !== null)
                    <x-badge :variant="$scoreVariant" class="tabular-nums">
                        Kecocokan {{ $scoreInt }}%
                    </x-badge>
                @else
                    <x-badge :variant="$statusVariant">{{ $statusLabel }}</x-badge>
                @endif
            </div>
        </div>

        <!-- Kuota Anggota Ringkas -->
        <div class="mt-3 flex items-center gap-2.5">
            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                <div
                    class="h-full rounded-full {{ $status === 'OPEN' ? 'bg-brand-primary' : ($status === 'FULL' ? 'bg-amber-500' : 'bg-slate-400') }}"
                    style="width: {{ $fillPercent }}%"
                ></div>
            </div>
            <span class="shrink-0 text-xs font-semibold tabular-nums text-ink-secondary">
                {{ $activeCount }}/{{ $maxMembers }} Anggota
            </span>
        </div>

        @if ($roles->isNotEmpty())
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($roles as $role)
                    <span class="rounded-md bg-brand-mint/75 px-2 py-0.5 text-xs font-semibold text-brand-dark">
                        {{ $role }}
                    </span>
                @endforeach
            </div>
        @endif

        @if ($skills->isNotEmpty())
            <div class="mt-2 flex flex-wrap gap-1.5">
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
        <div class="mt-4 border-t border-border-subtle/70 pt-3">
            <x-button
                :href="$href"
                variant="secondary"
                size="sm"
                class="w-full rounded-xl hover:border-brand-primary hover:bg-brand-mint/50 hover:text-brand-dark"
            >
                {{ $actionLabel }}
            </x-button>
        </div>
    @endif
</article>
