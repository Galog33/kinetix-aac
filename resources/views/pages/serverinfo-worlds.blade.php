@extends('layouts.app')

@section('title', 'Informações do servidor e rates')

{{-- Info do Servidor com mundos do Kinetix: cada um com o seu tipo de PvP e as suas rates. --}}
@section('content')
    <x-panel title="Informações dos Mundos" icon="book-open">
        <p class="text-xs">Cada mundo tem o seu tipo de PvP e as suas rates.</p>
    </x-panel>

    @foreach ($worlds as $world)
        <x-panel :title="$world['name']" icon="zap">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                <a href="{{ route('worlds.show', $world['name']) }}" class="rt-link font-semibold">Ver o mundo e quem está online</a>
                <x-world.pvp-badge :type="$world['pvp']" />
            </div>
            @if ($world['rates'])
                <x-world.rates :rates="$world['rates']" />
            @else
                <p class="text-xs text-muted">Rates não disponíveis.</p>
            @endif
        </x-panel>
    @endforeach
@endsection
