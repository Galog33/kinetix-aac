@extends('layouts.app')

@section('title', 'Team')

@php
    $staff = array_filter($groups, fn ($g) => $g['kind'] === 'staff');
    $tutors = array_filter($groups, fn ($g) => $g['kind'] === 'tutor');
@endphp

@section('content')
    <x-panel :title="'Team '.config('ot.name')" icon="users">
        <p class="text-xs">Meet who keeps the {{ config('ot.name') }} working: attending reports, organizing events and helping players every day.</p>

        <div class="mt-3 grid grid-cols-2 sm:grid-cols-5 gap-2">
            @foreach ($groups as $g)
                <x-card compact class="text-center">
                    <p class="text-lg font-bold">{{ count($g['members']) ?: '—' }}</p>
                    <p class="text-[10px] text-muted">{{ $g['title'] }}</p>
                </x-card>
            @endforeach
        </div>
    </x-panel>

    @foreach (['Staff' => [$staff, 'Gamemasters, Community Managers and Administrators serve all players.'], 'Tutores' => [$tutors, 'Senior Tutors and Tutors help players with doubts about the game.']] as $section => [$list, $intro])
        <x-panel :title="$section" :icon="$section === 'Staff' ? 'shield' : 'user-plus'">
            <p class="mb-3 text-xs">{{ $intro }}</p>
            @foreach ($list as $g)
                <div class="mb-3 last:mb-0">
                    <div class="flex items-baseline justify-between border-b border-line pb-1">
                        <p class="text-xs font-bold">{{ $g['title'] }}</p>
                        <p class="text-[10px] text-muted">{{ count($g['members']) }} {{ count($g['members']) === 1 ? 'membro' : 'membros' }}</p>
                    </div>
                    @if ($g['members'])
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($g['members'] as $m)
                                <a href="{{ route('characters', ['name' => $m['name']]) }}" class="tm-chip">
                                    <x-online-dot :online="$m['online']" show-offline />{{ $m['name'] }}
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-1.5 text-[11px] text-muted">No members at the moment.</p>
                    @endif
                </div>
            @endforeach
        </x-panel>
    @endforeach

    <p class="px-1 text-center text-[11px] italic text-muted">We wish you all the best gaming experience. Sincerely, the staff {{ config('ot.name') }}.</p>
@endsection
