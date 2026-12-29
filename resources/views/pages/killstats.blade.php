@extends('layouts.app')

@section('title', 'Kills Statistics')


@section('content')
    <x-panel title="Kills Statistics" icon="skull">
        <div class="max-w-xs">
            <label class="block text-xs text-muted mb-1">World</label>
            <x-select disabled title="The server has a single world"><option>{{ $gameWorld->name }}</option></x-select>
        </div>
        <p class="mt-2 text-[10px] text-muted">Players killed by creatures in the last 24 hours and the last 7 days.</p>
    </x-panel>

    <div class="pb-body"><div class="pb-content">
        @if ($totalWeek === 0)
            <x-empty>No deaths in the last seven days.</x-empty>
        @else
            <x-table scroll>
                    <thead>
                        <tr>
                            <th>Race</th>
                            <th class="text-center border-l border-line">Last Day</th>
                            <th class="text-center border-l border-line">Last week</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($players)
                            <tr class="border-b border-line bg-surface/30 font-semibold">
                                <td>Players</td>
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

    <x-panel title="Legenda" icon="book-open">
        <p class="text-[11px]"><strong>Last Day / Last Week:</strong> How many players died for this creature in the period. <strong>Players</strong> Counts the deaths in which the final blow was from another player.</p>
    </x-panel>
@endsection
