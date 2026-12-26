@props(['currentStep' => 1])

@php
    $steps = [
        1 => 'Email',
        2 => 'Verifikasi OTP',
        3 => 'Kata Sandi',
    ];
@endphp

<nav aria-label="Tahapan reset kata sandi" class="mb-6">
    <ol class="flex items-center justify-between gap-2">
        @foreach ($steps as $number => $label)
            @php
                $isCompleted = $number < $currentStep;
                $isCurrent = $number === $currentStep;
            @endphp
            <li class="flex flex-1 flex-col items-center text-center">
                <div class="flex w-full items-center">
                    <div class="h-0.5 flex-1 {{ $number === 1 ? 'bg-transparent' : ($isCompleted || $isCurrent ? 'bg-brand-primary' : 'bg-border-subtle') }}"></div>

                    <span
                        @if ($isCurrent) aria-current="step" @endif
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold transition-colors {{ $isCompleted ? 'bg-brand-primary text-white' : ($isCurrent ? 'border-2 border-brand-primary bg-brand-mint text-brand-dark' : 'border border-border-subtle bg-surface-canvas text-ink-secondary') }}"
                    >
                        @if ($isCompleted)
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                        @else
                            {{ $number }}
                        @endif
                    </span>

                    <div class="h-0.5 flex-1 {{ $number === 3 ? 'bg-transparent' : ($isCompleted ? 'bg-brand-primary' : 'bg-border-subtle') }}"></div>
                </div>
                <span class="mt-1.5 text-[11px] font-semibold {{ $isCurrent ? 'text-brand-dark' : ($isCompleted ? 'text-ink-primary' : 'text-ink-secondary') }}">
                    {{ $label }}
                </span>
            </li>
        @endforeach
    </ol>
</nav>
