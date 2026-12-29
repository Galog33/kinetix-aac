@extends('layouts.app')

@section('title', __('Mundos'))


@section('content')
    <x-panel title="{{ __('Visão Geral dos Mundos') }}" icon="users">
        @if ($world['record'] > 0)
            <p class="mb-3 text-xs">{{ __('Recorde Geral:') }} <strong><x-number :value="$world['record']" /> {{ $world['record'] === 1 ? __('jogador') : __('jogadores') }}</strong> {{ __('online ao mesmo tempo.') }}</p>
        @endif

        <x-table scroll>
                <thead>
                    <tr>
                        <th>{{ __('Mundo') }}</th>
                        <th class="text-center">Online</th>
                        <th>{{ __('Localização') }}</th>
                        <th>{{ __('Tipo de PvP') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><a href="{{ route('worlds.show', $world['name']) }}" class="rt-link font-semibold">{{ $world['name'] }}</a></td>
                        <td class="text-center">@if ($world['up'])<x-number :value="$world['online']" />@else<x-online-dot :online="false" label offline-tone="danger" />@endif</td>
                        <td>{{ $world['location'] }}</td>
                        <td><x-world.pvp-badge :type="$world['pvp']" /></td>
                    </tr>
                </tbody>
            </x-table>
    </x-panel>

    <x-panel :title="__('Legenda')" icon="book-open">
        <ul class="space-y-1 text-[11px]">
            <li><x-world.pvp-badge type="Optional PvP" class="mr-1" /> {{ __('Só é possível atacar outro jogador se os dois estiverem em guerra de guilda.') }}</li>
            <li><x-world.pvp-badge type="Open PvP" class="mr-1" /> {{ __('Qualquer jogador fora da área de proteção pode ser atacado, com punição por mortes injustas.') }}</li>
            <li><x-world.pvp-badge type="Retro Open PvP" class="mr-1" /> {{ __('Open PvP com as regras antigas de combate e de skulls.') }}</li>
            <li><x-world.pvp-badge type="Hardcore PvP" class="mr-1" /> {{ __('Ataque livre, sem punição por mortes injustas.') }}</li>
        </ul>
    </x-panel>
@endsection
