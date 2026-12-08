@extends('layouts.app')

@section('title', $team->name.' — TeamMatch')
@section('breadcrumb', 'Tim Saya / '.$team->name)

@section('content')
    <div class="space-y-6">
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">{{ $team->name }}</h1>
                    <p class="mt-1 text-sm text-ink-secondary">{{ $team->competition->name }}</p>
                </div>
                <x-badge variant="success">{{ $team->status->value }}</x-badge>
            </div>
            <p class="mt-4 text-sm text-ink-primary">{{ $team->description }}</p>
        </section>
    </div>
@endsection
