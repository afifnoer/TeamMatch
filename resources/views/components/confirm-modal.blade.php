@props([
    'name' => 'confirm-modal',
    'title' => 'Konfirmasi Tindakan',
    'message' => 'Apakah kamu yakin ingin melanjutkan tindakan ini?',
    'confirmText' => 'Ya, Lanjutkan',
    'cancelText' => 'Batal',
    'variant' => 'danger', // danger | primary
])

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-title-{{ $name }}"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-900/45"
        @click="open = false"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="relative z-10 w-full max-w-md overflow-hidden rounded-xl border border-border-subtle bg-surface-card shadow-xl"
    >
        <div class="p-5 sm:p-6">
            <h3 id="modal-title-{{ $name }}" class="text-base font-bold text-ink-primary">
                {{ $title }}
            </h3>
            <p class="mt-2 text-sm leading-relaxed text-ink-secondary">
                {{ $message }}
            </p>

            @if (isset($body))
                <div class="mt-4">
                    {{ $body }}
                </div>
            @endif
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-border-subtle bg-slate-50/75 px-5 py-3.5 sm:px-6">
            <x-button variant="secondary" size="sm" @click="open = false">
                {{ $cancelText }}
            </x-button>

            @if ($slot->isNotEmpty())
                {{ $slot }}
            @else
                <x-button :variant="$variant" size="sm" @click="open = false">
                    {{ $confirmText }}
                </x-button>
            @endif
        </div>
    </div>
</div>
