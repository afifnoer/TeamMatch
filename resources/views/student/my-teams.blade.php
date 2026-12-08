@extends('layouts.app')

@section('title', 'Tim Saya — TeamMatch')
@section('breadcrumb', 'Tim Saya')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">Tim Saya</h1>
                <p class="mt-1 text-sm text-ink-secondary">Daftar tim aktif dan riwayat kompetisi selesai milik Anda.</p>
            </div>
            <x-button :href="route('teams.create')" variant="primary" size="md">
                + Buat Tim Baru
            </x-button>
        </div>

        @php
            $displayTeams = $tab === 'completed' ? $completedTeams : $activeTeams;
        @endphp

        @if ($displayTeams->isEmpty())
            <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                <x-empty-state
                    :title="$tab === 'completed' ? 'Belum ada riwayat tim selesai' : 'Kamu belum tergabung di tim aktif mana pun'"
                    description="Buat tim baru untuk lomba pilihanmu atau jelajahi kompetisi aktif."
                />
            </div>
        @else
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($displayTeams as $team)
                    <x-team-card :team="$team" :href="route('teams.show', $team)" action-label="Kelola / Lihat Tim" />
                @endforeach
            </div>
        @endif
    </div>
@endsection
