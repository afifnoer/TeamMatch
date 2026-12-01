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
        x-transition.opacity
        class="fixed inset-0 bg-ink-primary/40 backdrop-blur-xs"
        @click="open = false"
    ></div>

    <div
        x-show="open"
        x-transition.scale.95
        class="relative z-10 w-full max-w-md rounded-2xl border border-border-subtle bg-surface-card p-6 shadow-xl"
    >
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

        <div class="mt-6 flex items-center justify-end gap-2.5">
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
