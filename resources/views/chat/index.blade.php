@extends('layouts.app')

@section('title', 'Chat Tim — TeamMatch')
@section('breadcrumb', $activeConversation ? 'Chat Tim / '.($activeConversation->team?->name ?? 'Percakapan') : 'Chat Tim')

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Enums\TeamStatus;
        use App\Support\DateTimeHelper;

        $authUser = auth()->user();
        $isLecturer = $authUser->isLecturer();

        $sidebarConversationsPayload = $conversations->map(static function ($conv): array {
            $latest = $conv->getAttribute('latest_message');
            $team = $conv->team;
            $comp = $conv->competition;

            $initials = collect(explode(' ', trim((string) ($team?->name ?? 'TM'))))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
                ->implode('');

            return [
                'id' => (int) $conv->id,
                'url' => route('chat.show', $conv),
                'team_name' => $team?->name ?? 'Tim',
                'team_initials' => $initials !== '' ? $initials : 'TM',
                'team_status' => $team?->status?->value ?? 'OPEN',
                'competition_name' => $comp?->name ?? 'Kompetisi',
                'competition_status' => $comp?->status?->value ?? 'OPEN',
                'members_count' => (int) ($conv->members_count ?? 0),
                'unread_count' => (int) ($conv->getAttribute('unread_count') ?? 0),
                'last_sender' => $latest?->sender?->name,
                'last_message' => $latest?->message,
                'last_time' => $latest?->created_at ? DateTimeHelper::formatTimeWib($latest->created_at) : null,
            ];
        })->values()->all();

        $activeTeam = $activeConversation?->team;
        $activeComp = $activeConversation?->competition;
        $activeTeamCompleted = $activeTeam?->status === TeamStatus::COMPLETED;
        $activeTeamDetailUrl = $activeTeam
            ? ($isLecturer ? route('lecturer.teams.show', $activeTeam) : route('teams.show', $activeTeam))
            : null;
        $activeTeamInitials = $activeTeam
            ? collect(explode(' ', trim($activeTeam->name)))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
                ->implode('')
            : 'TM';
    @endphp

    @if ($conversations->isEmpty())
        <section class="rounded-2xl border border-border-subtle bg-white p-8 shadow-xs">
            <x-empty-state
                title="Belum ada ruang chat tim"
                :description="$isLecturer
                    ? 'Ruang chat tim akan muncul otomatis setelah Anda menerima pengajuan pembimbingan dari tim mahasiswa.'
                    : 'Ruang chat tim otomatis tersedia saat kamu membentuk tim baru atau diterima bergabung ke dalam sebuah tim.'"
            >
                @if ($isLecturer)
                    <a
                        href="{{ route('lecturer.requests.index') }}"
                        class="inline-flex items-center rounded-xl bg-brand-primary px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-brand-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                    >
                        Lihat Pengajuan Bimbingan &rarr;
                    </a>
                @else
                    <div class="flex flex-wrap items-center justify-center gap-2.5">
                        <a
                            href="{{ route('teams.explore') }}"
                            class="inline-flex items-center rounded-xl bg-brand-primary px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-brand-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                        >
                            Cari Tim Sekarang
                        </a>
                        <a
                            href="{{ route('teams.my') }}"
                            class="inline-flex items-center rounded-xl border border-border-subtle bg-white px-4 py-2.5 text-xs font-semibold text-ink-primary transition hover:bg-surface-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                        >
                            Buka Tim Saya
                        </a>
                    </div>
                @endif
            </x-empty-state>
        </section>
    @else
        <div
            x-data="{
                searchQuery: '',
                showParticipants: false,
                currentUserId: {{ (int) $authUser->id }},
                activeConversationId: {{ $activeConversation ? (int) $activeConversation->id : 'null' }},
                indexUrl: @js(route('chat.index')),
                canSend: {{ $canSendMessage ? 'true' : 'false' }},
                sendUrl: @js($activeConversation ? route('chat.messages.store', $activeConversation) : ''),
                readUrl: @js($activeConversation ? route('chat.read', $activeConversation) : ''),
                conversations: @js($sidebarConversationsPayload),
                messages: @js($initialMessages),
                draft: '',
                sending: false,
                errorMessage: '',
                realtimeConnected: false,

                get filteredConversations() {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) return this.conversations;
                    return this.conversations.filter(c =>
                        c.team_name.toLowerCase().includes(q) ||
                        c.competition_name.toLowerCase().includes(q)
                    );
                },

                get totalUnread() {
                    return this.conversations.reduce((sum, c) => sum + (c.unread_count || 0), 0);
                },

                initialsOf(name) {
                    if (!name) return 'U';
                    return name.trim().split(/\s+/).slice(0, 2).map(p => p[0]?.toUpperCase() || '').join('');
                },

                shouldShowDateDivider(index) {
                    if (index === 0) return Boolean(this.messages[0]?.date_label);
                    return this.messages[index]?.date_label && this.messages[index]?.date_label !== this.messages[index - 1]?.date_label;
                },

                shouldShowSenderMeta(index) {
                    const current = this.messages[index];
                    if (!current || Number(current.sender?.id) === this.currentUserId) return false;
                    if (index === 0) return true;
                    const prev = this.messages[index - 1];
                    return !prev || Number(prev.sender?.id) !== Number(current.sender?.id) || prev.date_label !== current.date_label;
                },

                scrollToBottom() {
                    this.$nextTick(() => {
                        const container = this.$refs.messagesContainer;
                        if (container) {
                            container.scrollTop = container.scrollHeight;
                        }
                    });
                },

                appendMessage(payload) {
                    if (!payload || !payload.id) return;
                    const exists = this.messages.some(m => Number(m.id) === Number(payload.id));
                    if (exists) return;

                    this.messages.push({
                        id: payload.id,
                        conversation_id: payload.conversation_id,
                        sender: payload.sender || { id: 0, name: 'Pengguna', role: 'student' },
                        message: payload.message ?? '',
                        created_at: payload.created_at ?? '',
                        created_at_human: payload.created_at_human ?? '',
                        date_label: payload.date_label ?? 'Hari ini',
                    });

                    // Perbarui pratinjau pesan terakhir di sidebar
                    const conv = this.conversations.find(c => Number(c.id) === Number(payload.conversation_id));
                    if (conv) {
                        conv.last_sender = payload.sender?.name ?? '';
                        conv.last_message = payload.message ?? '';
                        conv.last_time = payload.created_at_human ?? '';
                        conv.unread_count = 0;
                    }

                    this.scrollToBottom();
                },

                async markAsRead() {
                    if (!this.readUrl) return;
                    const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? '';
                    try {
                        const res = await fetch(this.readUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        if (res.status === 401) {
                            window.location.reload();
                        }
                    } catch (e) {
                        // silent fallback
                    }
                },

                async sendMessage() {
                    if (!this.canSend || this.sending) return;
                    const text = this.draft.trim();
                    if (!text) return;

                    this.sending = true;
                    this.errorMessage = '';

                    const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? '';

                    try {
                        const response = await fetch(this.sendUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({ message: text }),
                        });

                        if (response.redirected || response.status === 401 || response.status === 419) {
                            this.errorMessage = 'Sesi Anda telah berakhir. Muat ulang halaman lalu masuk kembali untuk mengirim pesan.';
                            return;
                        }

                        const data = await response.json().catch(() => ({}));

                        if (!response.ok || !data?.id) {
                            this.errorMessage = data.message || 'Gagal mengirim pesan. Silakan coba lagi.';
                            return;
                        }

                        this.draft = '';
                        this.appendMessage(data);

                        if (this.$refs.composerInput) {
                            this.$refs.composerInput.style.height = 'auto';
                        }
                    } catch (e) {
                        this.errorMessage = 'Koneksi terganggu. Periksa jaringan lalu coba kirim kembali.';
                    } finally {
                        this.sending = false;
                        this.$nextTick(() => this.$refs.composerInput?.focus());
                    }
                },

                autoResize(el) {
                    el.style.height = 'auto';
                    el.style.height = Math.min(el.scrollHeight, 128) + 'px';
                },

                handleEscape(event) {
                    if (this.showParticipants) {
                        this.showParticipants = false;
                        return;
                    }
                    const tag = event?.target?.tagName?.toLowerCase();
                    if (tag === 'input' || tag === 'textarea' || tag === 'select') {
                        return;
                    }
                    if (this.activeConversationId && this.indexUrl) {
                        window.location.href = this.indexUrl;
                    }
                },

                init() {
                    this.scrollToBottom();

                    if (window.Echo && this.activeConversationId) {
                        const connection = window.Echo.connector?.pusher?.connection;
                        if (connection) {
                            this.realtimeConnected = connection.state === 'connected';
                            connection.bind('connected', () => { this.realtimeConnected = true; });
                            connection.bind('disconnected', () => { this.realtimeConnected = false; });
                            connection.bind('unavailable', () => { this.realtimeConnected = false; });
                            connection.bind('failed', () => { this.realtimeConnected = false; });
                        } else {
                            this.realtimeConnected = true;
                        }

                        window.Echo.private('conversation.' + this.activeConversationId)
                            .listen('MessageSent', (event) => {
                                this.appendMessage(event);
                                if (Number(event?.sender?.id) !== this.currentUserId) {
                                    this.markAsRead();
                                }
                            });
                    }
                }
            }"
            @keydown.window.escape="handleEscape($event)"
            class="flex h-[calc(100vh-8.75rem)] min-h-[560px] overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-xs"
        >
            <!-- ============================================================= -->
            <!-- KOLOM KIRI: DAFTAR PERCAKAPAN TIM                             -->
            <!-- ============================================================= -->
            <aside
                class="w-full shrink-0 flex-col border-r border-border-subtle bg-white lg:flex lg:w-80 xl:w-96 {{ $mobileShowRoom ? 'hidden lg:flex' : 'flex' }}"
                aria-label="Daftar Percakapan Tim"
            >
                <!-- Sidebar Header + Search -->
                <div class="border-b border-border-subtle p-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h1 class="text-base font-bold tracking-tight text-ink-primary">Chat Tim</h1>
                            <p class="text-xs text-ink-secondary">
                                <span class="tabular-nums">{{ $conversations->count() }}</span> ruang percakapan aktif
                            </p>
                        </div>
                        <span
                            x-show="totalUnread > 0"
                            x-cloak
                            class="inline-flex items-center rounded-full bg-brand-mint px-2.5 py-0.5 text-xs font-bold tabular-nums text-brand-dark"
                        >
                            <span x-text="totalUnread"></span>&nbsp;belum dibaca
                        </span>
                    </div>

                    <div class="relative mt-3">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-ink-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <input
                            type="search"
                            x-model="searchQuery"
                            placeholder="Cari nama tim atau kompetisi..."
                            aria-label="Cari percakapan tim"
                            class="w-full rounded-xl border border-border-subtle bg-surface-canvas py-2 pr-3 pl-9 text-xs text-ink-primary placeholder:text-ink-secondary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                        >
                    </div>
                </div>

                <!-- Conversation List -->
                <div class="flex-1 divide-y divide-border-subtle/70 overflow-y-auto">
                    <template x-for="conv in filteredConversations" :key="conv.id">
                        <a
                            :href="conv.url"
                            class="flex items-start gap-3 px-4 py-3.5 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-primary"
                            :class="Number(conv.id) === Number(activeConversationId)
                                ? 'bg-brand-mint/45 border-l-3 border-l-brand-primary'
                                : 'bg-white hover:bg-surface-canvas border-l-3 border-l-transparent'"
                        >
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border text-xs font-bold"
                                :class="Number(conv.id) === Number(activeConversationId)
                                    ? 'border-brand-primary/30 bg-brand-primary text-white'
                                    : 'border-brand-light bg-brand-mint text-brand-dark'"
                                x-text="conv.team_initials"
                            ></span>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-sm font-bold text-ink-primary" x-text="conv.team_name"></p>
                                    <span
                                        x-show="conv.last_time"
                                        class="shrink-0 text-[11px] font-medium tabular-nums text-ink-secondary"
                                        x-text="conv.last_time"
                                    ></span>
                                </div>

                                <div class="mt-0.5 flex items-center gap-1.5">
                                    <p class="truncate text-[11px] font-medium text-brand-dark/80" x-text="conv.competition_name"></p>
                                    <span
                                        x-show="conv.team_status === 'COMPLETED'"
                                        class="shrink-0 rounded-full bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600"
                                    >
                                        Selesai
                                    </span>
                                </div>

                                <div class="mt-1.5 flex items-center justify-between gap-2">
                                    <p class="truncate text-xs text-ink-secondary">
                                        <template x-if="conv.last_message">
                                            <span>
                                                <span class="font-semibold text-ink-primary/80" x-text="conv.last_sender + ': '"></span>
                                                <span x-text="conv.last_message"></span>
                                            </span>
                                        </template>
                                        <template x-if="!conv.last_message">
                                            <span class="italic">Belum ada pesan — mulai obrolan</span>
                                        </template>
                                    </p>

                                    <span
                                        x-show="conv.unread_count > 0"
                                        class="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-brand-primary px-1.5 text-[10px] font-bold tabular-nums text-white"
                                        x-text="conv.unread_count"
                                    ></span>
                                </div>
                            </div>
                        </a>
                    </template>

                    <div x-show="filteredConversations.length === 0" x-cloak class="px-5 py-10 text-center">
                        <p class="text-xs font-semibold text-ink-primary">Percakapan tidak ditemukan</p>
                        <p class="mt-1 text-xs text-ink-secondary">Coba gunakan kata kunci nama tim atau lomba lain.</p>
                    </div>
                </div>
            </aside>

            <!-- ============================================================= -->
            <!-- KOLOM KANAN: RUANG PESAN REAL-TIME                            -->
            <!-- ============================================================= -->
            <section
                class="min-w-0 flex-1 flex-col bg-surface-canvas/60 {{ $mobileShowRoom ? 'flex' : 'hidden lg:flex' }}"
                aria-label="Ruang Percakapan Aktif"
            >
                @if ($activeConversation && $activeTeam)
                    <!-- Room Header -->
                    <header class="relative flex h-16 shrink-0 items-center justify-between gap-3 border-b border-border-subtle bg-white px-4 sm:px-5">
                        <div class="flex min-w-0 items-center gap-3">
                            <a
                                href="{{ route('chat.index') }}"
                                aria-label="Kembali ke daftar percakapan"
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-border-subtle text-ink-secondary transition hover:bg-surface-canvas hover:text-ink-primary lg:hidden"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                                </svg>
                            </a>

                            <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-brand-light bg-brand-mint text-xs font-bold text-brand-dark sm:flex">
                                {{ $activeTeamInitials }}
                            </span>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="truncate text-sm font-extrabold text-ink-primary sm:text-base">
                                        {{ $activeTeam->name }}
                                    </h2>
                                    @if ($activeTeamCompleted)
                                        <x-badge variant="neutral">Selesai &middot; Hanya Baca</x-badge>
                                    @elseif ($activeComp?->status === CompetitionStatus::CLOSED)
                                        <x-badge variant="neutral">Lomba CLOSED</x-badge>
                                    @endif
                                </div>
                                <p class="truncate text-xs text-ink-secondary">
                                    {{ $activeComp?->name ?? 'Kompetisi' }}
                                    &middot;
                                    <span class="tabular-nums">{{ $participants->count() }} peserta</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <!-- Live Status Indicator -->
                            <span
                                class="hidden items-center gap-1.5 rounded-full border border-border-subtle bg-surface-canvas px-2.5 py-1 text-[11px] font-semibold text-ink-secondary sm:inline-flex"
                                :title="realtimeConnected ? 'Koneksi WebSocket Laravel Reverb aktif' : 'Mode sinkron standar'"
                            >
                                <span
                                    class="h-2 w-2 rounded-full"
                                    :class="realtimeConnected ? 'bg-brand-primary' : 'bg-slate-400'"
                                ></span>
                                <span x-text="realtimeConnected ? 'Live' : 'Aktif'"></span>
                            </span>

                            <!-- Participants Toggle -->
                            <div class="relative">
                                <button
                                    type="button"
                                    @click="showParticipants = !showParticipants"
                                    @click.outside="showParticipants = false"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs font-semibold text-ink-primary transition hover:bg-surface-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                >
                                    <svg class="h-4 w-4 text-ink-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <span class="hidden sm:inline">Peserta</span>
                                    <span class="tabular-nums text-ink-secondary">({{ $participants->count() }})</span>
                                </button>

                                <div
                                    x-show="showParticipants"
                                    x-cloak
                                    x-transition
                                    class="absolute right-0 z-20 mt-2 w-72 rounded-2xl border border-border-subtle bg-white p-3 shadow-lg"
                                >
                                    <div class="flex items-center justify-between border-b border-border-subtle pb-2">
                                        <p class="text-xs font-bold text-ink-primary">Peserta Ruang Chat</p>
                                        @if ($activeTeamDetailUrl)
                                            <a href="{{ $activeTeamDetailUrl }}" class="text-[11px] font-semibold text-brand-dark hover:underline">
                                                Detail Tim &rarr;
                                            </a>
                                        @endif
                                    </div>
                                    <ul class="mt-2 max-h-60 space-y-1.5 overflow-y-auto">
                                        @foreach ($participants as $participant)
                                            @php
                                                $pInitials = collect(explode(' ', trim($participant->name)))
                                                    ->filter()
                                                    ->take(2)
                                                    ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
                                                    ->implode('');
                                            @endphp
                                            <li class="flex items-center justify-between gap-2 rounded-xl px-2 py-1.5 hover:bg-surface-canvas">
                                                <div class="flex min-w-0 items-center gap-2">
                                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-mint text-[11px] font-bold text-brand-dark">
                                                        {{ $pInitials }}
                                                    </span>
                                                    <span class="truncate text-xs font-semibold text-ink-primary">{{ $participant->name }}</span>
                                                </div>
                                                @if ($participant->isLecturer())
                                                    <span class="shrink-0 rounded-full bg-brand-mint px-2 py-0.5 text-[10px] font-bold text-brand-dark">
                                                        Dosen
                                                    </span>
                                                @elseif ((int) $participant->id === (int) $activeTeam->leader_id)
                                                    <span class="shrink-0 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700">
                                                        Ketua
                                                    </span>
                                                @else
                                                    <span class="shrink-0 text-[10px] font-medium text-ink-secondary">
                                                        Anggota
                                                    </span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>

                            <!-- Tutup Room Aktif (Desktop) -->
                            <a
                                href="{{ route('chat.index') }}"
                                title="Tutup ruang chat (Esc)"
                                aria-label="Tutup ruang chat"
                                class="hidden items-center gap-1.5 rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 text-xs font-semibold text-ink-secondary transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary lg:inline-flex"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                                </svg>
                                <span>Tutup</span>
                            </a>
                        </div>
                    </header>

                    <!-- Messages Stream -->
                    <div
                        x-ref="messagesContainer"
                        class="flex-1 space-y-3 overflow-y-auto px-4 py-5 sm:px-6"
                    >
                        <!-- Empty Room State -->
                        <div
                            x-show="messages.length === 0"
                            class="flex h-full flex-col items-center justify-center text-center"
                        >
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-mint text-brand-dark">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                                </svg>
                            </div>
                            <p class="mt-3 text-sm font-bold text-ink-primary">Ruang Chat {{ $activeTeam->name }}</p>
                            <p class="mt-1 max-w-sm text-xs leading-relaxed text-ink-secondary">
                                Mulai koordinasi jadwal diskusi, pembagian tugas, atau bimbingan lomba bersama seluruh anggota tim.
                            </p>
                        </div>

                        <!-- Rendered Messages (100% XSS-safe dengan x-text — AUD-20) -->
                        <template x-for="(msg, index) in messages" :key="msg.id">
                            <div>
                                <!-- Date Divider -->
                                <div x-show="shouldShowDateDivider(index)" class="my-4 flex items-center justify-center">
                                    <span
                                        class="rounded-full border border-border-subtle bg-white px-3 py-0.5 text-[11px] font-semibold text-ink-secondary shadow-2xs"
                                        x-text="msg.date_label"
                                    ></span>
                                </div>

                                <!-- Own Message (Right-aligned, #16A34A) -->
                                <template x-if="Number(msg.sender?.id) === currentUserId">
                                    <div class="flex flex-col items-end">
                                        <div class="max-w-[82%] rounded-2xl rounded-br-md bg-brand-primary px-4 py-2.5 text-sm leading-relaxed text-white shadow-xs sm:max-w-[72%]">
                                            <p class="whitespace-pre-wrap break-words" x-text="msg.message"></p>
                                        </div>
                                        <span class="mt-1 px-1 text-[11px] font-medium tabular-nums text-ink-secondary" x-text="msg.created_at_human"></span>
                                    </div>
                                </template>

                                <!-- Other Participant Message (Left-aligned, #F1F5F9 + Badge Dosen) -->
                                <template x-if="Number(msg.sender?.id) !== currentUserId">
                                    <div class="flex items-end gap-2.5">
                                        <div class="w-8 shrink-0">
                                            <span
                                                x-show="shouldShowSenderMeta(index)"
                                                class="flex h-8 w-8 items-center justify-center rounded-xl text-[11px] font-bold"
                                                :class="msg.sender?.role === 'lecturer'
                                                    ? 'border border-brand-light bg-brand-mint text-brand-dark'
                                                    : 'border border-border-subtle bg-white text-ink-primary'"
                                                x-text="initialsOf(msg.sender?.name)"
                                            ></span>
                                        </div>

                                        <div class="max-w-[82%] sm:max-w-[72%]">
                                            <div x-show="shouldShowSenderMeta(index)" class="mb-1 flex flex-wrap items-center gap-1.5 px-1">
                                                <span class="text-xs font-bold text-ink-primary" x-text="msg.sender?.name"></span>
                                                <span
                                                    x-show="msg.sender?.role === 'lecturer'"
                                                    class="inline-flex items-center rounded-full bg-brand-mint px-2 py-0.5 text-[10px] font-bold text-brand-dark"
                                                >
                                                    Dosen
                                                </span>
                                            </div>
                                            <div
                                                class="rounded-2xl rounded-bl-md border px-4 py-2.5 text-sm leading-relaxed text-ink-primary shadow-2xs"
                                                :class="msg.sender?.role === 'lecturer'
                                                    ? 'border-brand-light bg-white'
                                                    : 'border-border-subtle/80 bg-[#F1F5F9]'"
                                            >
                                                <p class="whitespace-pre-wrap break-words" x-text="msg.message"></p>
                                            </div>
                                            <span class="mt-1 inline-block px-1 text-[11px] font-medium tabular-nums text-ink-secondary" x-text="msg.created_at_human"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <!-- Footer: Composer or Read-Only COMPLETED Banner -->
                    <footer class="shrink-0 border-t border-border-subtle bg-white p-3.5 sm:px-5 sm:py-4">
                        @if ($canSendMessage)
                            <div
                                x-show="errorMessage !== ''"
                                x-cloak
                                class="mb-2.5 flex items-center justify-between gap-2 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
                                role="alert"
                            >
                                <span x-text="errorMessage"></span>
                                <button type="button" @click="errorMessage = ''" class="font-semibold hover:underline">Tutup</button>
                            </div>

                            <form @submit.prevent="sendMessage()" class="flex items-end gap-2.5">
                                <div class="relative flex-1">
                                    <label for="chat_message_input" class="sr-only">Tulis pesan tim</label>
                                    <textarea
                                        id="chat_message_input"
                                        x-ref="composerInput"
                                        x-model="draft"
                                        @input="autoResize($el)"
                                        @keydown.enter.exact.prevent="sendMessage()"
                                        rows="1"
                                        maxlength="2000"
                                        placeholder="Tulis pesan untuk tim... (Enter untuk kirim, Shift+Enter baris baru)"
                                        class="block max-h-32 w-full resize-none rounded-xl border border-border-subtle bg-surface-canvas px-4 py-2.5 text-sm leading-relaxed text-ink-primary placeholder:text-ink-secondary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                    ></textarea>
                                    <span
                                        x-show="draft.length > 1600"
                                        x-cloak
                                        class="absolute right-3 bottom-1.5 text-[10px] font-semibold tabular-nums"
                                        :class="draft.length >= 1950 ? 'text-red-600' : 'text-ink-secondary'"
                                        x-text="draft.length + ' / 2000'"
                                    ></span>
                                </div>

                                <button
                                    type="submit"
                                    :disabled="sending || draft.trim() === ''"
                                    class="inline-flex h-11 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-xl bg-brand-primary px-4 text-xs font-semibold text-white shadow-xs transition hover:bg-brand-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <svg x-show="!sending" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                                    </svg>
                                    <svg x-show="sending" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <circle class="opacity-25" cx="12" cy="12" r="10"></circle>
                                        <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8"></path>
                                    </svg>
                                    <span class="hidden sm:inline" x-text="sending ? 'Mengirim...' : 'Kirim'"></span>
                                </button>
                            </form>
                        @else
                            <div class="flex items-center justify-center gap-2.5 rounded-xl border border-border-subtle bg-surface-canvas px-4 py-3 text-center text-xs font-semibold text-ink-secondary">
                                <svg class="h-4 w-4 shrink-0 text-ink-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                </svg>
                                <span>Tim telah selesai — ruang chat dalam mode hanya baca</span>
                            </div>
                        @endif
                    </footer>
                @else
                    <!-- Mode Tanpa Room Aktif (Idle / No Room Selected) -->
                    <div class="flex h-full flex-col items-center justify-center px-6 py-10 text-center">
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl border border-brand-light bg-brand-mint text-brand-dark shadow-2xs">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                            </svg>
                        </div>
                        <h2 class="mt-4 text-base font-bold tracking-tight text-ink-primary">
                            Pilih ruang chat tim
                        </h2>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-ink-secondary">
                            Pilih salah satu percakapan tim di sebelah kiri untuk melihat riwayat pesan dan mulai berdiskusi bersama anggota maupun dosen pembimbing.
                        </p>
                        <div class="mt-4 inline-flex items-center gap-2 rounded-full border border-border-subtle bg-white px-3.5 py-1.5 text-xs font-medium text-ink-secondary shadow-2xs">
                            <span class="h-2 w-2 rounded-full bg-brand-primary" aria-hidden="true"></span>
                            <span class="tabular-nums">
                                {{ $conversations->count() }} ruang chat tersedia
                                <template x-if="totalUnread > 0">
                                    <span>&middot; <strong class="font-semibold text-brand-dark" x-text="totalUnread"></strong> belum dibaca</span>
                                </template>
                                <template x-if="totalUnread === 0">
                                    <span>&middot; belum ada room dibuka</span>
                                </template>
                            </span>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    @endif
@endsection
