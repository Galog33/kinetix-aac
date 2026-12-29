@extends('layouts.app')

@section('title', 'Bans')

@php
    $fmt = fn ($ts) => \Illuminate\Support\Carbon::createFromTimestamp($ts)->setTimezone(config('app.timezone'))->locale('en')->translatedFormat('M j, Y, H:i');
@endphp

@section('content')
    <x-panel title="Bans" icon="shield">
        <div class="max-w-xs">
            <label class="block text-xs text-muted mb-1">World</label>
            <x-select disabled title="The server has a single world"><option>{{ $gameWorld->name }}</option></x-select>
        </div>
        <p class="mt-3 text-xs">Total de bans ativos: <strong><x-number :value="$total" /></strong></p>
        <p class="text-[10px] text-muted">Last updated: <x-date :value="$updated" format="d/m/Y, H:i:s" /></p>
    </x-panel>

    <div class="pb-body"><div class="pb-content">
        @if ($bans->isEmpty())
            <x-empty>No active bans.</x-empty>
        @else
            <x-table scroll>
                    <thead>
                        <tr>
                            <th>Character</th>
                            <th>Reason</th>
                            <th class="whitespace-nowrap">Banned</th>
                            <th class="whitespace-nowrap">Exhale</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bans as $i => $b)
                            <tr>
                                <td>@if ($b->name)<x-character.link :name="$b->name" />@else <span class="text-muted">—</span>@endif</td>
                                <td>{{ $b->reason }}</td>
                                <td class="whitespace-nowrap">{{ $fmt($b->banned_at) }}</td>
                                <td class="whitespace-nowrap">{!! $b->permanent ? '<span class="font-semibold text-danger">Permanente</span>' : e($fmt($b->expires_at)) !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        @endif
        <x-pagination :paginator="$bans" label="bans" />
    </div></div>
@endsection
