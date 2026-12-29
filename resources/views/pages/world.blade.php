@extends('layouts.app')

@section('title', __('Mundo').' '.$world['name'])

@php
    $url = fn (array $q) => route('worlds.show', $world['name']).'?'.http_build_query(array_filter($q));
@endphp

@section('content')
    <x-panel :title="__('Informações do Mundo - :world', ['world' => $world['name']])" icon="users">
        <x-back-link :href="route('worlds')" class="mb-3">{{ __('Voltar para Visão Geral') }}</x-back-link>
        <x-table variant="info">
            <tbody>
                <tr><th>Status:</th><td><x-online-dot :online="$world['up']" label offline-tone="danger" /></td></tr>
                <tr><th>{{ __('Jogadores Online:') }}</th><td><x-number :value="$world['online']" /></td></tr>
                @if ($world['record'] > 0)<tr><th>{{ __('Recorde Online:') }}</th><td><x-number :value="$world['record']" /> {{ $world['record'] === 1 ? __('jogador') : __('jogadores') }}</td></tr>@endif
                <tr><th>{{ __('Localização:') }}</th><td>{{ $world['location'] }}</td></tr>
                <tr><th>{{ __('Tipo de PvP:') }}</th><td>{{ $world['pvp'] }}</td></tr>
                @if ($world['created'])<tr><th>{{ __('Data de Criação:') }}</th><td><x-date :value="$world['created']" format="j \d\e M. \d\e Y" /></td></tr>@endif
            </tbody>
        </x-table>
    </x-panel>

    @if ($rates = $world['rates'])
        <x-panel :title="__('Rates do Mundo')" icon="zap">
            <x-world.rates :rates="$rates" />
        </x-panel>
    @endif

    <x-panel :title="__('Jogadores Online (:count)', ['count' => App\Support\DisplayNumber::format($world['online'])])" icon="users">
        @php
            $sortQuery = ['sort' => $sort === 'name' ? null : $sort, 'dir' => request('dir') ? $dir : null];
            $letterTabs = ['' => ['label' => __('Todos'), 'href' => $url($sortQuery)]];
            foreach (range('A', 'Z') as $l) {
                $letterTabs[$l] = ['label' => $l, 'href' => $url(['letter' => $l] + $sortQuery)];
            }
        @endphp
        <x-tabs :label="__('Filtrar por letra')" :current="$letter" :items="$letterTabs" tight class="mb-3" />

        @if ($players->isEmpty())
            <x-empty compact>{{ __('Nenhum jogador online') }}{{ $letter ? ' '.__('com a letra :letter', ['letter' => $letter]) : '' }}.</x-empty>
        @else
            <x-table scroll class="min-w-max">
                    <thead>
                        <tr>
                            <x-table.sort column="name" :sort="$sort" :direction="$dir">{{ __('Nome') }}</x-table.sort>
                            <x-table.sort column="level" :sort="$sort" :direction="$dir" first="desc" align="center">{{ __('Nível') }}</x-table.sort>
                            <x-table.sort column="vocation" :sort="$sort" :direction="$dir">{{ __('Vocação') }}</x-table.sort>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($players as $p)
                            <tr>
                                <td><x-character.link :name="$p->name" /></td>
                                <td class="text-center">{{ $p->level }}</td>
                                <td>{{ config('ot.vocations')[$p->vocation] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        @endif
    </x-panel>
@endsection
