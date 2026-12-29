@extends('layouts.app')

@section('title', 'VIP & Loyalty')

@php
    $cell = fn ($v) => $v === true ? '<span class="vp-yes">✓</span>' : ($v === false ? '<span class="vp-no">✗</span>' : e($v));
    $titles = config('ot.loyalty.titles');
    $bonusFor = function (int $points) use ($rules) {
        $pct = 0;
        foreach (config('ot.loyalty.bonus') as [$min, $p]) { if ($points >= $min) { $pct = $p; } }
        return $pct * $rules['multiplier'];
    };
    $fmtPct = fn ($v) => $v > 0 ? '+'.rtrim(rtrim(App\Support\DisplayNumber::format($v, 1), '0'), ',').'%' : '0';
@endphp

@section('content')
    <x-panel title="VIP Benefits" icon="crown">
        <x-table scroll>
                <thead>
                    <tr>
                        <th>Benefit</th>
                        <th class="w-32 text-center"><span class="inline-flex items-center gap-1"><x-icon name="user" class="w-3 h-3" />Gratuita</span></th>
                        <th class="vp-col-vip w-32 text-center"><span class="inline-flex items-center gap-1"><x-icon name="crown" class="w-3 h-3" />VIP</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (config('ot.vip.benefits') as $row)
                        <tr>
                            <td>
                                {{ $row[0] }}
                                @isset($row[3])<span class="vp-tip" title="{{ $row[3] }}" tabindex="0" aria-label="{{ $row[3] }}">i</span>@endisset
                            </td>
                            <td class="text-center">{!! $cell($row[1]) !!}</td>
                            <td class="vp-col-vip text-center">{!! $cell($row[2]) !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        <div class="mt-3 flex flex-wrap justify-center gap-2">
            @auth
                <x-button icon="crown" :href="route('shop')">Buy VIP Time</x-button>
            @else
                <x-button icon="log-in" :href="route('login')">Come in to buy VIP</x-button>
            @endauth
        </div>
    </x-panel>

    @if ($rules['enabled'])
        <x-panel title="Loyalty Information" icon="award">
            <ul class="mb-3 list-disc space-y-1 pl-5 text-xs">
                @if ($rules['per_creation_day'] > 0)
                    <li>Each day of existence of the account grants {{ $rules['per_creation_day'] }} {{ $rules['per_creation_day'] === 1 ? 'ponto' : 'pontos' }} de loyalty.</li>
                @endif
                @if ($rules['per_premium_purchased'] > 0)
                    <li>Each day of VIP purchased grants {{ $rules['per_premium_purchased'] }} {{ $rules['per_premium_purchased'] === 1 ? 'ponto' : 'pontos' }} of loyalty, so the purchase is credited.</li>
                @endif
                @if ($rules['per_premium_spent'] > 0)
                    <li>Each day of VIP used grants {{ $rules['per_premium_spent'] }} {{ $rules['per_premium_spent'] === 1 ? 'ponto' : 'pontos' }} de loyalty.</li>
                @endif
                <li>The points define the title and bonus in the skills, as shown in the table below.</li>
                <li>The bonus applies to all the account characters and cannot be transferred.</li>
                <li>The title appears when someone looks at the character.</li>
                <li>When entering the game, the log server shows the current bonus and how many points you have.</li>
            </ul>

            @if ($mine)
                <x-card class="mb-3 grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-[11px]">
                    <div><p class="text-muted">Your points</p><p class="text-sm font-bold"><x-number :value="$mine['points']" /></p></div>
                    <div><p class="text-muted">Title</p><p class="font-semibold">{{ $mine['title'] ?? 'None' }}</p></div>
                    <div><p class="text-muted">Bonuses on the skills</p><p class="font-semibold">{{ $fmtPct($mine['bonus']) }}</p></div>
                    <div><p class="text-muted">Next title</p><p class="font-semibold">{!! $mine['next'] ? e($mine['next']['name']).'<br><span class="font-normal text-muted">faltam '.e(App\Support\DisplayNumber::format($mine['next']['points'] - $mine['points'])).' pontos</span>' : '—' !!}</p></div>
                </x-card>
            @endif

            <x-table scroll>
                    <thead><tr><th>Title</th><th class="text-center">Points Required</th><th class="text-center">Bonuses on Skills</th></tr></thead>
                    <tbody>
                        @foreach ($titles as [$title, $points])
                            <tr @class(['vp-current' => $mine && $mine['title'] === $title])>
                                <td>{{ $title }}</td>
                                <td class="text-center"><x-number :value="$points" /></td>
                                <td class="text-center">{{ $fmtPct($bonusFor($points)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>

            <div class="mt-3 overflow-x-auto">
                <x-table>
                    <thead><tr><th>Minimum Points</th><th class="text-center">Bonuses on Skills</th></tr></thead>
                    <tbody>
                        @foreach (config('ot.loyalty.bonus') as [$min, $pct])
                            <tr><td><x-number :value="$min" /></td><td class="text-center">{{ $fmtPct($pct * $rules['multiplier']) }}</td></tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>

            <p class="mt-3 text-[11px] text-muted">The bonus increases the progress of all skills and the magic level, for all vocations. It is a percentage of the accumulated workout, so the one who trained the most wins more levels with the same bonus.</p>
        </x-panel>
    @endif
@endsection
