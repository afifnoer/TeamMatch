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

<article {{ $attributes->merge(['class' => 'group flex flex-col justify-between rounded-2xl border border-border-subtle bg-white p-6 transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-primary/45 hover:shadow-[0_10px_30px_-14px_rgba(20,83,45,0.16)]']) }}>
    <div>
        <!-- Quiet Metadata Row (No Stacked Pill Clutter) -->
        <div class="flex items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2 font-medium text-ink-secondary">
                @if ($status === 'OPEN')
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-primary" aria-hidden="true"></span>
                @else
                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400" aria-hidden="true"></span>
                @endif
                <span>{{ $type ?: ($status === 'OPEN' ? 'Terbuka' : 'Arsip') }}</span>
            </div>

            @if ($isVerified)
                <span
                    title="Kompetisi terverifikasi oleh Dosen atau Admin"
                    class="inline-flex items-center gap-1 font-semibold text-brand-dark"
                >
                    <svg class="h-3.5 w-3.5 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.403 12.652a3 3 0 0 0 0-5.304 3 3 0 0 0-3.75-3.751 3 3 0 0 0-5.305 0 3 3 0 0 0-3.751 3.75 3 3 0 0 0 0 5.305 3 3 0 0 0 3.75 3.751 3 3 0 0 0 5.305 0 3 3 0 0 0 3.751-3.75Zm-2.546-4.46a.75.75 0 0 0-1.214-.883l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                    </svg>
                    <span>Terverifikasi</span>
                </span>
            @elseif ($status !== 'OPEN')
                <span class="font-medium text-slate-500">Arsip</span>
            @endif
        </div>

        <h3 class="mt-3.5 text-[16px] font-bold leading-snug tracking-[-0.01em] text-ink-primary transition-colors group-hover:text-brand-dark">
            {{ $name }}
        </h3>

        <p class="mt-1.5 truncate text-xs text-ink-secondary">
            {{ $organizer }}
        </p>

        <!-- Clean Tabular Key Metrics -->
        <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-border-subtle/80 pt-4 text-xs">
            <div>
                <dt class="text-ink-secondary">Batas Daftar</dt>
                <dd class="mt-1 font-semibold tabular-nums {{ $isUrgent ? 'text-amber-700' : 'text-ink-primary' }}">
                    @if ($isUrgent)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                            {{ $formattedDeadline }}
                        </span>
                    @else
                        {{ $formattedDeadline }}
                    @endif
                </dd>
            </div>

            <div class="text-right">
                <dt class="text-ink-secondary">Tim Mencari</dt>
                <dd class="mt-1 font-semibold text-ink-primary tabular-nums">
                    {{ $openTeamsCount }} Tim Terbuka
                </dd>
            </div>
        </dl>
    </div>

    <!-- Understated Action Row -->
    <div class="mt-5 border-t border-border-subtle/60 pt-4">
        <a
            href="{{ route('competitions.show', ['competition' => $id]) }}"
            class="inline-flex w-full items-center justify-between text-xs font-bold text-brand-dark transition-colors hover:text-brand-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
        >
            <span>Lihat Detail Lomba</span>
            <span class="transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
        </a>
    </div>
</article>
