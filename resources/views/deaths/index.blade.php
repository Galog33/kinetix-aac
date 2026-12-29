@extends('layouts.app')

@section('title', 'Latest Deaths')

@php
    $who = fn ($name, $isPlayer) => $isPlayer
        ? '<a href="'.e(route('characters', ['name' => $name])).'" class="rt-link">'.e($name).'</a>'
        : e($name);
@endphp

@section('content')
    <x-panel title="Latest Deaths" icon="skull">
        <form method="GET" action="{{ route('deaths') }}" data-autosubmit data-loading-target="#deaths-results" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label for="guild" class="block text-xs text-muted mb-1">Guild</label>
                <x-select id="guild" name="guild">
                    <option value="0">All Guilds</option>
                    @foreach ($guilds as $id => $name)<option value="{{ $id }}" @selected($guild === $id)>{{ $name }}</option>@endforeach
                </x-select>
            </div>
            <div>
                <label for="level" class="block text-xs text-muted mb-1">Minimum Level</label>
                <x-input id="level" name="level" type="number" min="0" :value="$minLevel ?: ''" placeholder="0" />
            </div>
            <div>
                <label for="type" class="block text-xs text-muted mb-1">Type of Death</label>
                <x-select id="type" name="type">
                    <option value="">All Deaths</option>
                    <option value="pvp" @selected($type === 'pvp')>PvP Deaths Only</option>
                    <option value="pve" @selected($type === 'pve')>Only Deaths PvE</option>
                </x-select>
            </div>
        </form>
    </x-panel>

    <div class="pb-body"><div class="pb-content" id="deaths-results">
        @if ($deaths->isEmpty())
            <x-empty>No death found.</x-empty>
        @else
            <x-table scroll>
                    <thead>
                        <tr>
                            <th class="whitespace-nowrap">Time</th>
                            <th>World</th>
                            <th>Death Information</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($deaths as $i => $d)
                            <tr>
                                <td class="whitespace-nowrap text-muted"><x-date :value="$d->time" format="j M Y, H:i:s" /></td>
                                <td class="text-muted">{{ $gameWorld->name }}</td>
                                <td>
                                    {!! $who($d->name, true) !!} morreu no level {{ $d->level }} por {!! $who($d->killed_by, $d->is_player) !!}@if ($d->mostdamage_by && $d->mostdamage_by !== $d->killed_by) (maior dano por {!! $who($d->mostdamage_by, $d->mostdamage_is_player) !!})@endif.
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        @endif
        <x-pagination :paginator="$deaths" label="deaths" />
    </div></div>
@endsection
