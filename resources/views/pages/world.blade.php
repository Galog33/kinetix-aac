@extends('layouts.app')

@section('title', 'World '.$world['name'])

@php
    $url = fn (array $q) => route('worlds.show', $world['name']).'?'.http_build_query(array_filter($q));
@endphp

@section('content')
    <x-panel :title="'World Information - '.$world['name']" icon="users">
        <x-back-link :href="route('worlds')" class="mb-3">Back to Overview</x-back-link>
        <x-table variant="info">
            <tbody>
                <tr><th>Status:</th><td><x-online-dot :online="$world['up']" label offline-tone="danger" /></td></tr>
                <tr><th>Online Players:</th><td><x-number :value="$world['online']" /></td></tr>
                @if ($world['record'] > 0)<tr><th>Recorde Online:</th><td><x-number :value="$world['record']" /> {{ $world['record'] === 1 ? 'jogador' : 'jogadores' }}</td></tr>@endif
                <tr><th>Location:</th><td>{{ $world['location'] }}</td></tr>
                <tr><th>PvP Type:</th><td>{{ $world['pvp'] }}</td></tr>
                @if ($world['created'])<tr><th>Date Created:</th><td><x-date :value="$world['created']" format="M j, Y" /></td></tr>@endif
            </tbody>
        </x-table>
    </x-panel>

    <x-panel :title="'Online Players ('.App\Support\DisplayNumber::format($world['online']).')'" icon="users">
        @php
            $sortQuery = ['sort' => $sort === 'name' ? null : $sort, 'dir' => request('dir') ? $dir : null];
            $letterTabs = ['' => ['label' => 'All', 'href' => $url($sortQuery)]];
            foreach (range('A', 'Z') as $l) {
                $letterTabs[$l] = ['label' => $l, 'href' => $url(['letter' => $l] + $sortQuery)];
            }
        @endphp
        <x-tabs label="Filtrar por letra" :current="$letter" :items="$letterTabs" tight class="mb-3" />

        @if ($players->isEmpty())
            <x-empty compact>No online player{{ $letter ? " com a letra {$letter}" : '' }}.</x-empty>
        @else
            <x-table scroll class="min-w-max">
                    <thead>
                        <tr>
                            <x-table.sort column="name" :sort="$sort" :direction="$dir">Name</x-table.sort>
                            <x-table.sort column="level" :sort="$sort" :direction="$dir" first="desc" align="center">Level</x-table.sort>
                            <x-table.sort column="vocation" :sort="$sort" :direction="$dir">Vocation</x-table.sort>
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
