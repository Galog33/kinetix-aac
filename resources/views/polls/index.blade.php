@extends('layouts.app')

@section('title', 'Polls')

@php
    $period = fn ($p) => $p->starts_at->setTimezone(config('app.timezone'))->locale('en')->translatedFormat('j M Y, H:i').' - '.$p->ends_at->setTimezone(config('app.timezone'))->locale('en')->translatedFormat('j M Y, H:i');
@endphp

@section('content')
    <x-panel title="Community surveys" icon="newspaper">
        <p class="text-xs">Vote for the community polls and get your voice heard! Click a poll to see the details and vote.</p>
    </x-panel>

    <x-panel title="Active Enquiries" icon="zap">
        @forelse ($active as $p)
            <a href="{{ route('polls.show', $p) }}" class="lg-doc mb-2">
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-bold text-link">{{ $p->title }}</span>
                    <span class="block text-[10px] text-muted">{{ $period($p) }} • {{ $p->voters_count }} {{ $p->voters_count === 1 ? 'voto' : 'votos' }}</span>
                </span>
                <x-button variant="success" size="sm" as="span">Vote</x-button>
            </a>
        @empty
            <p class="py-2 text-xs text-muted">There are no active polls at the moment.</p>
        @endforelse
    </x-panel>

    <x-panel title="Closed polls" icon="hourglass">
        @forelse ($closed as $p)
            <a href="{{ route('polls.show', $p) }}" class="lg-doc mb-2">
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-bold text-link">{{ $p->title }}</span>
                    <span class="block text-[10px] text-muted">{{ $period($p) }} • {{ $p->voters_count }} {{ $p->voters_count === 1 ? 'voto' : 'votos' }}</span>
                </span>
                <x-icon name="chevron-right" class="w-3.5 h-3.5 shrink-0" />
            </a>
        @empty
            <p class="py-2 text-xs text-muted">No polls closed.</p>
        @endforelse
        <x-pagination :paginator="$closed" label="polls" />
    </x-panel>
@endsection
