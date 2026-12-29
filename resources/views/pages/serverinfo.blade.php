@extends('layouts.app')

@section('title', 'Server information and rates')

@php
    $mult = fn ($v) => \App\Support\ServerInfo::multiplier((float) $v);
    $stageTitles = ['experience' => ['Experience', 'From Level', 'To Level'], 'skill' => ['Skill', 'From Skill', 'To Skill'], 'magic' => ['Magic', 'From Magic Level', 'To Magic Level']];
@endphp

@section('content')
    @unless ($configured)
        <x-alert type="error">The server configuration is not configured or could not be read. The values below may be incomplete.</x-alert>
    @endunless

    @if (config('ot.kinetix_config'))
        <x-panel title="General Information" icon="book-open">
            <ul class="space-y-1.5 text-xs">
                <li>Type of world: <strong>{{ $worldType }}</strong>.</li>
                @if ($kinetix && $kinetix['helps_beginners'])
                    <li>Beginner experience bonus of up to <strong>100%</strong>, decreasing to zero at level 50.</li>
                @endif
            </ul>
        </x-panel>
        @if ($kinetix)
            <x-panel title="Server Rates" icon="zap">
                <x-table class="max-w-sm">
                    <thead><tr><th>Rate</th><th class="text-right">Multiplier</th></tr></thead>
                    <tbody>
                        @foreach ($kinetix['rates'] as $label => $value)
                            <tr><td>{{ $label }}</td><td class="text-right font-semibold">{{ $mult($value) }}</td></tr>
                        @endforeach
                    </tbody>
                </x-table>
                <x-table class="mt-3 max-w-sm">
                    <thead><tr><th>Experience from level</th><th class="text-right">Multiplier</th></tr></thead>
                    <tbody>
                        @foreach ($kinetix['experience'] as $level => $rate)
                            <tr><td>{{ $level }}</td><td class="text-right font-semibold">{{ $mult($rate) }}</td></tr>
                        @endforeach
                    </tbody>
                </x-table>
            </x-panel>
            <x-panel title="Stamina" icon="hourglass">
                <x-table>
                    <thead><tr><th>Stamina remaining</th><th>Experience</th></tr></thead>
                    <tbody>
                        <tr><td>Above 39 hours (Premium)</td><td>150%</td></tr>
                        <tr><td>Above 14 hours (otherwise)</td><td>100%</td></tr>
                        <tr><td>14 hours or less</td><td>50%</td></tr>
                    </tbody>
                </x-table>
            </x-panel>
        @endif
    @else

    <x-panel title="General Information" icon="book-open">
        <ul class="space-y-1.5 text-xs">
            @if ($saveTime)<li>Daily save server occurs at <strong>{{ $saveTime }}</strong> ({{ config('ot.server_info.timezone_label') }}).</li>@endif
            <li>Type of world: <strong>{{ $worldType }}</strong>.</li>
            @if ($protectionLevel)<li>Players up to level <strong>{{ $protectionLevel }}</strong> are protected from attacks by other players.</li>@endif
            @if ($lowLevelBonus)<li>Bonus experience of up to <strong>{{ $lowLevelBonus }}%</strong> for characters up to level 50.</li>@endif
        </ul>
    </x-panel>

    <x-panel title="Server Rates" icon="zap">
        @if ($useStages && $stages)
            <div class="grid gap-3 md:grid-cols-3">
                @foreach ($stageTitles as $key => [$name, $from, $to])
                    @continue(empty($stages[$key]))
                    <x-table>
                        <thead><tr><th>{{ $name }}</th><th class="text-center">{{ $from }}</th><th class="text-center">{{ $to }}</th><th class="text-right">Multiplier</th></tr></thead>
                        <tbody>
                            @foreach ($stages[$key] as $s)
                                <tr><td></td><td class="text-center">{{ $s['from'] }}</td><td class="text-center">{{ $s['to'] ?? '∞' }}</td><td class="text-right font-semibold">{{ $mult($s['multiplier']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endforeach
            </div>
            @isset($rates['Loot'])<p class="mt-2 text-xs">Loot: <strong>{{ $mult($rates['Loot']) }}</strong> · Spawn: <strong>{{ $mult($rates['Spawn'] ?? 1) }}</strong></p>@endisset
        @elseif ($rates)
            <x-table class="max-w-sm">
                <thead><tr><th>Rate</th><th class="text-right">Multiplier</th></tr></thead>
                <tbody>@foreach ($rates as $label => $v)<tr><td>{{ $label }}</td><td class="text-right font-semibold">{{ $mult($v) }}</td></tr>@endforeach</tbody>
            </x-table>
        @else
            <p class="text-xs text-muted">Rates not available.</p>
        @endif
    </x-panel>

    @if ($house['level'] || $house['period'] || $house['inactivity'] !== null)
        <x-panel title="Houses" icon="key-round">
            <x-table>
                <tbody>
                    @if ($house['level'])<tr><td>Level required to buy home</td><td class="text-right font-semibold">{{ $house['level'] }}</td></tr>@endif
                    @if ($house['period'])<tr><td>Rental period</td><td class="text-right font-semibold">{{ $house['period'] }}</td></tr>@endif
                    @if ($house['byAccount'] !== null)<tr><td>House belongs to</td><td class="text-right font-semibold">{{ $house['byAccount'] ? 'Account' : 'Character' }}</td></tr>@endif
                </tbody>
            </x-table>
            @if ($house['inactivity'])
                <p class="mt-2 text-[11px]"><strong>Note:</strong> if you stay offline for more than {{ $house['inactivity'] }} days, you'll lose your home.</p>
            @endif
            <p class="mt-3 mb-1 text-xs font-semibold">House Commands</p>
            <x-table>
                <thead><tr><th>Command</th><th>Description</th></tr></thead>
                <tbody>
                    <tr><td class="font-mono"><x-copy value='aleta sio' label="Copy command" /></td><td>Open the house's guest list</td></tr>
                    <tr><td class="font-mono"><x-copy value='aleta som' label="Copy command" /></td><td>Open the list of sub-owners of the house</td></tr>
                    <tr><td class="font-mono"><x-copy value='aleta grav' label="Copy command" /></td><td>Open the list of who can open the front door</td></tr>
                    <tr><td class="font-mono"><x-copy value='alana sio "name"' label="Copy command" /></td><td>Kicks a player out of the house</td></tr>
                    <tr><td class="font-mono"><x-copy value='alana sio' label="Copy command" /></td><td>Leave the house</td></tr>
                </tbody>
            </x-table>
        </x-panel>
    @endif

    @if ($stamina['enabled'])
        <x-panel title="Stamina" icon="hourglass">
            <p class="mb-1 text-xs font-semibold">Stamina Effects</p>
            <x-table>
                <thead><tr><th>Stamina Range</th><th>Effect</th></tr></thead>
                <tbody>
                    <tr><td>42:00 ~ 39:01</td><td>EXP bonus (+50%, VIP account only)</td></tr>
                    <tr><td>39:00 ~ 14:01</td><td>EXP normal</td></tr>
                    <tr><td>14:00 ~ 00:00</td><td>Reduced EXP (-50%)</td></tr>
                </tbody>
            </x-table>
            <p class="mt-3 mb-1 text-xs font-semibold">Regeneration</p>
            <x-table>
                <thead><tr><th>Condition</th><th>Regeneration</th></tr></thead>
                <tbody>
                    <tr><td>Every 3 minutes offline (stamina up to 39:00)</td><td>+1 minute</td></tr>
                    <tr><td>Every 6 minutes offline (green stamina above 39:00)</td><td>+1 minute</td></tr>
                    @if ($stamina['pz'])
                        <tr><td>Each {{ $stamina['orangeDelay'] }} {{ $stamina['orangeDelay'] == 1 ? 'minute' : 'minutes' }} in protection zone (up to 39:00 VIP)</td><td>+{{ $stamina['pzGain'] }} minute</td></tr>
                        <tr><td>Each {{ $stamina['greenDelay'] }} minutes in protection zone (green, VIP)</td><td>+{{ $stamina['pzGain'] }} minute</td></tr>
                    @endif
                    @if ($stamina['trainer'])
                        <tr><td>Each {{ $stamina['trainerDelay'] }} minutes attacking a trainer</td><td>+{{ $stamina['trainerGain'] }} minute</td></tr>
                    @endif
                </tbody>
            </x-table>
        </x-panel>
    @endif

    @if ($frags['red'] || $frags['day'])
        <x-panel title="Frags" icon="skull">
            @unless ($skulls)
                <p class="mb-2 text-[11px]"><strong>Note:</strong> this world is Optional PvP and has no skull system.</p>
            @endunless
            <div class="grid gap-3 md:grid-cols-2">
                <x-table>
                    <thead><tr><th>Category</th><th class="text-right">Duration</th></tr></thead>
                    <tbody>
                        @if ($frags['fragHours'])<tr><td>Frag</td><td class="text-right">{{ rtrim(rtrim(App\Support\DisplayNumber::format($frags['fragHours'], 1), '0'), '.') }} hours</td></tr>@endif
                        @if ($frags['red'])<tr><td>Red Skull</td><td class="text-right">{{ $frags['red'] }} days</td></tr>@endif
                        @if ($frags['black'])<tr><td>Black Skull</td><td class="text-right">{{ $frags['black'] }} days</td></tr>@endif
                    </tbody>
                </x-table>
                <x-table>
                    <thead><tr><th>Required Kills</th><th class="text-center">Daily</th><th class="text-center">Weekly</th><th class="text-center">Monthly</th></tr></thead>
                    <tbody>
                        <tr><td>Red Skull</td><td class="text-center">{{ $frags['day'] }}</td><td class="text-center">{{ $frags['week'] }}</td><td class="text-center">{{ $frags['month'] }}</td></tr>
                        <tr><td>Black Skull</td><td class="text-center">{{ $frags['day'] * 2 }}</td><td class="text-center">{{ $frags['week'] * 2 }}</td><td class="text-center">{{ $frags['month'] * 2 }}</td></tr>
                    </tbody>
                </x-table>
            </div>
        </x-panel>
    @endif
    @endif
@endsection
