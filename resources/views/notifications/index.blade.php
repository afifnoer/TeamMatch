@extends('layouts.app')

@section('title', 'Notifikasi — TeamMatch')
@section('breadcrumb', 'Notifikasi')

@section('content')
    @php
        use App\Support\DateTimeHelper;
    @endphp

    <div class="mx-auto max-w-4xl space-y-6">
        <!-- Header Card -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">Notifikasi</h1>
                        @if ($unreadCount > 0)
                            <x-badge variant="warning" class="tabular-nums">{{ $unreadCount }} Belum Dibaca</x-badge>
                        @else
                            <x-badge variant="success">Semua Terbaca</x-badge>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Pembaruan seputar lamaran gabung, undangan tim, dan aktivitas keanggotaan kamu.
                    </p>
                </div>

                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}" class="shrink-0">
                        @csrf
                        <x-button type="submit" variant="outline" size="sm">
                            Tandai Semua Dibaca
                        </x-button>
                    </form>
                @endif
            </div>

            <!-- Filter Tabs -->
            <div class="mt-5 flex items-center gap-2 border-t border-border-subtle pt-4">
                <a
                    href="{{ route('notifications.index', ['filter' => 'all']) }}"
                    class="rounded-xl px-3.5 py-1.5 text-xs font-semibold transition {{ $filter === 'all' ? 'bg-brand-primary text-white' : 'bg-surface-canvas text-ink-secondary hover:text-ink-primary' }}"
                >
                    Semua Notifikasi
                </a>
                <a
                    href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                    class="rounded-xl px-3.5 py-1.5 text-xs font-semibold transition {{ $filter === 'unread' ? 'bg-brand-primary text-white' : 'bg-surface-canvas text-ink-secondary hover:text-ink-primary' }}"
                >
                    Belum Dibaca ({{ $unreadCount }})
                </a>
            </div>
        </section>

        <!-- Notifications List -->
        @if ($notifications->isEmpty())
            <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                <x-empty-state
                    :title="$filter === 'unread' ? 'Tidak ada notifikasi yang belum dibaca' : 'Belum ada notifikasi'"
                    :description="$filter === 'unread'
                        ? 'Semua pemberitahuan pentingmu sudah dibaca.'
                        : 'Aktivitas rekrutmen, undangan tim, dan pembaruan anggota akan muncul di sini.'"
                >
                    @if ($filter === 'unread')
                        <x-button :href="route('notifications.index')" variant="outline" size="sm">
                            Lihat Semua Notifikasi
                        </x-button>
                    @endif
                </x-empty-state>
            </div>
        @else
            <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-xs divide-y divide-border-subtle">
                @foreach ($notifications as $notification)
                    @php
                        $isUnread = $notification->read_at === null;
                        $targetUrl = is_array($notification->data) ? ($notification->data['url'] ?? null) : null;
                        $hasValidUrl = is_string($targetUrl) && str_starts_with($targetUrl, '/') && ! str_starts_with($targetUrl, '//') && ! str_starts_with($targetUrl, '/\\');
                    @endphp

                    <div class="flex flex-col gap-3 p-5 transition sm:flex-row sm:items-start sm:justify-between {{ $isUnread ? 'bg-brand-mint/25' : 'bg-white' }}">
                        <div class="flex min-w-0 items-start gap-3.5">
                            <span
                                class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $isUnread ? 'bg-brand-primary' : 'bg-slate-200' }}"
                                aria-hidden="true"
                            ></span>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-sm font-bold text-ink-primary">{{ $notification->title }}</h2>
                                    @if ($isUnread)
                                        <span class="rounded-full bg-brand-mint px-2 py-0.5 text-[10px] font-bold text-brand-dark">Baru</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                    {{ $notification->message }}
                                </p>
                                <p class="mt-2 text-[11px] font-medium tabular-nums text-ink-secondary">
                                    {{ DateTimeHelper::formatDateTimeWib($notification->created_at) }}
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2 pl-6 sm:pl-0">
                            @if ($hasValidUrl)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                    @csrf
                                    <input type="hidden" name="follow" value="1">
                                    <x-button type="submit" variant="outline" size="sm">
                                        Buka &rarr;
                                    </x-button>
                                </form>
                            @endif

                            @if ($isUnread)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                    @csrf
                                    <x-button type="submit" variant="secondary" size="sm">
                                        Tandai Dibaca
                                    </x-button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </section>

            @if ($notifications->hasPages())
                <div class="pt-1">
                    {{ $notifications->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
