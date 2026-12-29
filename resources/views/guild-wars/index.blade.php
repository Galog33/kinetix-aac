@extends('layouts.app')

@section('title', 'Guild Wars')

@section('content')
    <x-panel title="Guild Wars" icon="swords">
        @if ($guildName)
            <p class="mb-2 text-xs">Showing the Wars of <strong>{{ $guildName }}</strong>. <a href="{{ route('guild-wars') }}" class="rt-link">View all</a></p>
        @endif
        <p class="mb-2 text-xs font-semibold">Best Guilds</p>
        @if ($top->isEmpty())
            <p class="text-xs text-muted">No registered war yet.</p>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                @foreach ($top as $i => $g)
                    <x-card as="a" compact href="{{ route('guilds.show', $g['name']) }}" class="text-center">
                        <span class="block text-base">{{ ['🥇', '🥈', '🥉'][$i] ?? '#'.($i + 1) }}</span>
                        <span class="block truncate text-xs font-semibold text-link">{{ $g['name'] }}</span>
                        <span class="block text-[10px] text-muted">{{ $g['wins'] }} wins · {{ $g['kills'] }} kills</span>
                    </x-card>
                @endforeach
            </div>
        @endif
    </x-panel>

    <x-panel title="Active Wars" icon="zap">
        @forelse ($active as $w)
            <x-guild-war.card :war="$w" />
        @empty
            <x-empty compact>No active war.</x-empty>
        @endforelse
    </x-panel>

    <x-panel title="History of Wars" icon="hourglass">
        @forelse ($history as $w)
            <x-guild-war.card :war="$w" />
        @empty
            <x-empty compact>No war ended.</x-empty>
        @endforelse
    </x-panel>
@endsection
