@php
    $flashMap = [
        'success' => [
            'accent' => 'border-l-brand-primary',
            'iconColor' => 'text-brand-primary',
            'label' => 'Berhasil',
        ],
        'error' => [
            'accent' => 'border-l-red-500',
            'iconColor' => 'text-red-600',
            'label' => 'Terjadi Kesalahan',
        ],
        'warning' => [
            'accent' => 'border-l-amber-500',
            'iconColor' => 'text-amber-600',
            'label' => 'Perhatian',
        ],
        'info' => [
            'accent' => 'border-l-blue-500',
            'iconColor' => 'text-blue-600',
            'label' => 'Informasi',
        ],
    ];

    $activeType = null;
    $activeMessage = null;

    foreach (array_keys($flashMap) as $type) {
        if (session()->has($type)) {
            $activeType = $type;
            $activeMessage = session($type);
            break;
        }
    }
@endphp

@if ($activeType && $activeMessage)
    @php($style = $flashMap[$activeType])
    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, 4500)"
        x-show="show"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1.5"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-1.5"
        role="status"
        aria-live="polite"
        class="fixed top-20 right-4 z-50 w-[calc(100%-2rem)] max-w-sm rounded-xl border border-border-subtle border-l-4 bg-white p-4 shadow-lg {{ $style['accent'] }}"
    >
        <div class="flex items-start gap-3">
            <div class="mt-0.5 shrink-0 {{ $style['iconColor'] }}">
                @if ($activeType === 'success')
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                    </svg>
                @elseif ($activeType === 'error')
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                    </svg>
                @elseif ($activeType === 'warning')
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                    </svg>
                @else
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.253a.25.25 0 0 1 .244.304l-.459 2.066A1.75 1.75 0 0 0 10.747 15H11a.75.75 0 0 0 0-1.5h-.253a.25.25 0 0 1-.244-.304l.459-2.066A1.75 1.75 0 0 0 9.253 9H9Z" clip-rule="evenodd" />
                    </svg>
                @endif
            </div>

            <div class="min-w-0 flex-1 text-xs">
                <p class="font-semibold text-ink-primary">{{ $style['label'] }}</p>
                <p class="mt-0.5 leading-relaxed text-ink-secondary">{{ $activeMessage }}</p>
            </div>

            <button
                type="button"
                @click="show = false"
                class="rounded-md p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                aria-label="Tutup notifikasi"
            >
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>
        </div>
    </div>
@endif
