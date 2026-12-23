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

<article {{ $attributes->merge(['class' => 'group flex flex-col justify-between rounded-2xl border border-border-subtle bg-surface-card p-5 shadow-2xs transition duration-200 hover:-translate-y-0.5 hover:border-brand-primary/45 hover:shadow-md']) }}>
    <div>
        <!-- Top Meta Row -->
        <div class="flex items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2">
                @if ($status === 'OPEN')
                    <x-badge variant="success" dot="true">Terbuka</x-badge>
                @else
                    <x-badge variant="neutral" dot="true">Arsip</x-badge>
                @endif

                @if ($type)
                    <span class="truncate text-xs font-medium text-ink-secondary">{{ $type }}</span>
                @endif
            </div>

            @if ($isVerified)
                <span
                    class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-brand-primary"
                    title="Kompetisi terverifikasi oleh Dosen atau Admin"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.403 12.652a3 3 0 0 0 0-5.304 3 3 0 0 0-3.75-3.751 3 3 0 0 0-5.305 0 3 3 0 0 0-3.751 3.75 3 3 0 0 0 0 5.305 3 3 0 0 0 3.75 3.751 3 3 0 0 0 5.305 0 3 3 0 0 0 3.751-3.75Zm-2.546-4.46a.75.75 0 0 0-1.214-.883l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                    </svg>
                    <span class="hidden sm:inline">Terverifikasi</span>
                </span>
            @endif
        </div>

        <!-- Title & Organizer -->
        <h3 class="mt-3.5 line-clamp-2 text-[15px] font-bold leading-snug text-ink-primary transition-colors group-hover:text-brand-dark">
            {{ $name }}
        </h3>

        <p class="mt-1.5 flex items-center gap-1.5 text-xs text-ink-secondary">
            <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
            </svg>
            <span class="truncate">{{ $organizer }}</span>
        </p>

        <!-- Compact 2-Column Metric Surface -->
        <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-surface-canvas px-3.5 py-2.5 text-xs">
            <div class="min-w-0">
                <p class="text-[11px] font-medium text-ink-secondary">Batas Daftar</p>
                <p class="mt-0.5 truncate font-semibold tabular-nums {{ $isUrgent ? 'text-amber-700' : 'text-ink-primary' }}">
                    {{ $formattedDeadline }}
                </p>
            </div>

            <div class="min-w-0 border-l border-border-subtle pl-3">
                <p class="text-[11px] font-medium text-ink-secondary">Tim Terbuka</p>
                <p class="mt-0.5 truncate font-semibold tabular-nums {{ $openTeamsCount > 0 ? 'text-brand-dark' : 'text-ink-secondary' }}">
                    {{ $openTeamsCount }} Tim
                </p>
            </div>
        </div>
    </div>

    <!-- Clean Centered CTA (Tanpa Panah) -->
    <div class="mt-4">
        <x-button
            :href="route('competitions.show', ['competition' => $id])"
            variant="secondary"
            size="sm"
            class="w-full rounded-xl hover:border-brand-primary hover:bg-brand-mint/50 hover:text-brand-dark"
        >
            Lihat Detail Lomba
        </x-button>
    </div>
</article>
