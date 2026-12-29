@extends('layouts.app')

@section('title', __('Guerras de Guilda'))

@section('content')
    <x-panel title="{{ __('Guerras de Guilda') }}" icon="swords">
        @if ($guildName)
            <p class="mb-2 text-xs">{{ __('Mostrando as guerras de') }} <strong>{{ $guildName }}</strong>. <a href="{{ route('guild-wars') }}" class="rt-link">{{ __('Ver todas') }}</a></p>
        @endif
        <p class="mb-2 text-xs font-semibold">{{ __('Melhores Guildas') }}</p>
        @if ($top->isEmpty())
            <p class="text-xs text-muted">{{ __('Nenhuma guerra registrada ainda.') }}</p>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                @foreach ($top as $i => $g)
                    <x-card as="a" compact href="{{ route('guilds.show', $g['name']) }}" class="text-center">
                        <span class="block text-base">{{ ['🥇', '🥈', '🥉'][$i] ?? '#'.($i + 1) }}</span>
                        <span class="block truncate text-xs font-semibold text-link">{{ $g['name'] }}</span>
                        <span class="block text-[10px] text-muted">{{ $g['wins'] }} {{ __('vitórias ·') }} {{ $g['kills'] }} kills</span>
                    </x-card>
                @endforeach
            </div>
        @endif
    </x-panel>

    <x-panel title="{{ __('Guerras Ativas') }}" icon="zap">
        @forelse ($active as $w)
            <x-guild-war.card :war="$w" />
        @empty
            <x-empty compact>{{ __('Nenhuma guerra ativa.') }}</x-empty>
        @endforelse
    </x-panel>

    <x-panel title="{{ __('Histórico de Guerras') }}" icon="hourglass">
        @forelse ($history as $w)
            <x-guild-war.card :war="$w" />
        @empty
            <x-empty compact>{{ __('Nenhuma guerra encerrada.') }}</x-empty>
        @endforelse
    </x-panel>
@endsection
