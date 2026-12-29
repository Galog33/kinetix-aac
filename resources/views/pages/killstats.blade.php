@extends('layouts.app')

@section('title', __('Estatísticas de Kills'))


@section('content')
    <x-panel title="{{ __('Estatísticas de Kills') }}" icon="skull">
        <div class="max-w-xs">
            <label class="block text-xs text-muted mb-1">{{ __('Mundo') }}</label>
            <x-select disabled title="{{ __('O servidor tem um único mundo') }}"><option>{{ $gameWorld->name }}</option></x-select>
        </div>
        <p class="mt-2 text-[10px] text-muted">{{ __('Jogadores mortos por criaturas nas últimas 24 horas e nos últimos 7 dias.') }}</p>
    </x-panel>

    <div class="pb-body"><div class="pb-content">
        @if ($totalWeek === 0)
            <x-empty>{{ __('Nenhuma morte nos últimos 7 dias.') }}</x-empty>
        @else
            <x-table scroll>
                    <thead>
                        <tr>
                            <th>{{ __('Raça') }}</th>
                            <th class="text-center border-l border-line">{{ __('Último Dia') }}</th>
                            <th class="text-center border-l border-line">{{ __('Última Semana') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($players)
                            <tr class="border-b border-line bg-surface/30 font-semibold">
                                <td>{{ __('Jogadores') }}</td>
                                <td class="text-center border-l border-line"><x-number :value="$players->day" /></td>
                                <td class="text-center border-l border-line"><x-number :value="$players->week" /></td>
                            </tr>
                        @endif
                        @foreach ($creatures as $i => $c)
                            <tr @class(['border-b border-line hover:bg-hover', 'bg-surface/30' => $i % 2 === 1])>
                                <td>{{ $c->race }}</td>
                                <td class="text-center border-l border-line"><x-number :value="$c->day" /></td>
                                <td class="text-center border-l border-line"><x-number :value="$c->week" /></td>
                            </tr>
                        @endforeach
                        <tr class="bg-surface font-bold">
                            <td>Total</td>
                            <td class="text-center border-l border-line"><x-number :value="$totalDay" /></td>
                            <td class="text-center border-l border-line"><x-number :value="$totalWeek" /></td>
                        </tr>
                    </tbody>
                </x-table>
        @endif
    </div></div>

    <x-panel :title="__('Legenda')" icon="book-open">
        <p class="text-[11px]"><strong>{{ __('Último Dia / Última Semana:') }}</strong> {{ __('quantos jogadores morreram para esta criatura no período. A linha') }} <strong>{{ __('Jogadores') }}</strong> {{ __('conta as mortes em que o golpe final foi de outro jogador.') }}</p>
    </x-panel>
@endsection
