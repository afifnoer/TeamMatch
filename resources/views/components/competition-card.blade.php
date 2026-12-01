@props([
    'competition',
])

@php
    use App\Support\DateTimeHelper;

    $id = data_get($competition, 'id');
    $name = data_get($competition, 'name');
    $organizer = data_get($competition, 'organizer');
    $type = data_get($competition, 'competition_type');
    $registrationEnd = data_get($competition, 'registration_end');
    $isVerified = (bool) data_get($competition, 'is_verified', false);
    $statusValue = data_get($competition, 'status');
    $status = $statusValue instanceof \BackedEnum ? $statusValue->value : (string) $statusValue;
    $openTeamsCount = (int) data_get($competition, 'open_teams_count', 0);

    $formattedDeadline = $registrationEnd ? DateTimeHelper::formatDateWib($registrationEnd) : '-';
    $isUrgent = $registrationEnd && $status === 'OPEN'
        ? DateTimeHelper::isDeadlineUrgent($registrationEnd)
        : false;
@endphp

<article {{ $attributes->merge(['class' => 'group flex flex-col justify-between rounded-2xl border border-border-subtle bg-surface-card p-5 shadow-xs transition duration-150 hover:border-brand-primary/40 hover:shadow-sm']) }}>
    <div>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                @if ($status === 'OPEN')
                    <x-badge variant="success">Terbuka</x-badge>
                @else
                    <x-badge variant="neutral">Arsip</x-badge>
                @endif

                @if ($type)
                    <x-badge variant="neutral">{{ $type }}</x-badge>
                @endif
            </div>

            @if ($isVerified)
                <x-badge variant="success" title="Kompetisi terverifikasi oleh Dosen atau Admin">
                    <svg class="h-3.5 w-3.5 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                    </svg>
                    Terverifikasi
                </x-badge>
            @endif
        </div>

        <h3 class="text-base font-bold text-ink-primary transition-colors group-hover:text-brand-dark">
            {{ $name }}
        </h3>

        <p class="mt-1 flex items-center gap-1.5 text-xs text-ink-secondary">
            <svg class="h-4 w-4 shrink-0 text-ink-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
            </svg>
            <span class="truncate">{{ $organizer }}</span>
        </p>

        <div class="mt-4 space-y-2 border-t border-border-subtle/80 pt-3.5 text-xs">
            <div class="flex items-center justify-between gap-2">
                <span class="text-ink-secondary">Batas Daftar</span>
                @if ($isUrgent)
                    <span class="inline-flex items-center gap-1 rounded-md bg-amber-100 px-2 py-0.5 font-semibold text-amber-800 tabular-nums">
                        {{ $formattedDeadline }}
                    </span>
                @else
                    <span class="font-semibold text-ink-primary tabular-nums">{{ $formattedDeadline }}</span>
                @endif
            </div>

            <div class="flex items-center justify-between gap-2">
                <span class="text-ink-secondary">Tim Terbuka</span>
                <span class="font-semibold text-brand-dark tabular-nums">
                    {{ $openTeamsCount }} Tim Terbuka
                </span>
            </div>
        </div>
    </div>

    <div class="mt-5">
        <x-button
            :href="route('competitions.show', ['competition' => $id])"
            variant="outline"
            size="sm"
            class="w-full justify-between"
        >
            <span>Lihat Detail Lomba</span>
            <span aria-hidden="true">&rarr;</span>
        </x-button>
    </div>
</article>
