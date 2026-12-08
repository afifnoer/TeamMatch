@extends('layouts.app')

@section('title', 'Buat Tim Baru — TeamMatch')
@section('breadcrumb', 'Tim Saya / Buat Tim')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <h1 class="text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">Buat Tim Baru</h1>
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <form method="POST" action="{{ route('teams.store') }}" class="space-y-4">
                @csrf
                <p class="text-sm text-ink-secondary">Formulir wizard 2 langkah lengkap disempurnakan pada TASK-029.</p>
                <x-button type="submit" variant="primary" size="md">Simpan Tim</x-button>
            </form>
        </section>
    </div>
@endsection
