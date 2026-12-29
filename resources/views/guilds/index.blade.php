@extends('layouts.app')

@section('title', __('Guildas'))

@section('content')
    <x-panel title="{{ __('Guildas') }}" icon="shield">
        <x-status />
        @if ($readOnly)<x-guild.in-game class="mb-3" />@endif
        <form method="GET" action="{{ route('guilds') }}" class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-3 items-end">
            <div>
                <label class="block text-xs text-muted mb-1">{{ __('Mundo') }}</label>
                <x-select disabled title="{{ __('O servidor tem um único mundo') }}"><option>{{ $gameWorld->name }}</option></x-select>
            </div>
            <div>
                <label for="gname" class="block text-xs text-muted mb-1">{{ __('Buscar (Nome)') }}</label>
                <x-input id="gname" type="text" name="name" :value="$search" maxlength="30" placeholder="{{ __('Nome da guilda') }}" />
            </div>
            <x-button size="sm" icon="search" class="h-[30px]">{{ __('Buscar') }}</x-button>
        </form>
    </x-panel>

    <x-panel :title="$search !== '' ? __('Resultado da busca') : __('Guildas Ativas em :world', ['world' => $gameWorld->name])" icon="users">
        <x-slot:actions>
            @if (! $readOnly && auth()->check())<x-button variant="success" size="sm" :href="route('guilds.create')">{{ __('Criar Guilda') }}</x-button>@endif
        </x-slot:actions>

        @if ($guilds->isEmpty())
            <x-empty>{{ __('Nenhuma guilda encontrada.') }}</x-empty>
        @else
            <x-table scroll>
                    <thead><tr><th class="px-3 w-20">Logo</th><th class="px-3">{{ __('Descrição') }}</th><th class="px-3 text-right">{{ __('Ações') }}</th></tr></thead>
                    <tbody>
                        @foreach ($guilds as $i => $g)
                            <tr>
                                <td class="py-2 px-3 align-top"><a href="{{ route('guilds.show', $g->name) }}" class="inline-flex"><x-guild.logo :name="$g->name" :src="$g->logo" :emblem="$g->emblem ?? 0" /></a></td>
                                <td class="py-2 px-3 align-top">
                                    <div class="flex flex-wrap items-center gap-1.5 text-sm font-bold">{{ $g->name }}
                                        @if ($readOnly && ! $g->is_active)<x-badge variant="warning" soft icon="hourglass">{{ __('Em formação') }}</x-badge>@endif
                                        @if ($readOnly && $g->applications_open)<x-badge variant="success" soft icon="door-open">{{ __('Aceitando candidaturas') }}</x-badge>@endif
                                    </div>
                                    <div class="text-muted line-clamp-3 break-words">{{ $g->summary !== '' ? $g->summary : '-' }}</div>
                                    <div class="mt-0.5 text-[10px] text-muted">{{ $g->members }} {{ $g->members == 1 ? __('membro') : __('membros') }}</div>
                                </td>
                                <td class="py-2 px-3 align-top text-right"><x-button size="sm" :href="route('guilds.show', $g->name)">{{ __('Ver') }}</x-button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        @endif
        <x-pagination :paginator="$guilds" label="{{ __('guildas') }}" />
    </x-panel>
@endsection
