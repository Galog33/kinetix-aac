@extends('layouts.app')

@section('title', 'Worlds')


@section('content')
    <x-panel title="Overview of the Worlds" icon="users">
        @if ($world['record'] > 0)
            <p class="mb-3 text-xs">Recorde Geral: <strong><x-number :value="$world['record']" /> {{ $world['record'] === 1 ? 'jogador' : 'jogadores' }}</strong> online at the same time.</p>
        @endif

        <x-table scroll>
                <thead>
                    <tr>
                        <th>World</th>
                        <th class="text-center">Online</th>
                        <th>Location</th>
                        <th>PvP Type</th>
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

    <x-panel title="Legenda" icon="book-open">
        <ul class="space-y-1 text-[11px]">
            <li><x-world.pvp-badge type="Optional PvP" class="mr-1" /> It's only possible to attack another player if they're both at guild war.</li>
            <li><x-world.pvp-badge type="Open PvP" class="mr-1" /> Any player outside the protection area can be attacked, with punishment for unjust deaths.</li>
            <li><x-world.pvp-badge type="Retro Open PvP" class="mr-1" /> Open PvP with the old rules of combat and skulls.</li>
            <li><x-world.pvp-badge type="Hardcore PvP" class="mr-1" /> Free attack, no punishment for unjust deaths.</li>
        </ul>
    </x-panel>
@endsection
