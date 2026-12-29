@extends('layouts.app')

@section('title', __('Informações do servidor e rates'))

@php
    $mult = fn ($v) => \App\Support\ServerInfo::multiplier((float) $v);
    $stageTitles = ['experience' => [__('Experience'), __('Do Level'), __('Até Level')], 'skill' => ['Skill', __('Do Skill'), __('Até Skill')], 'magic' => ['Magic', __('Do Magic'), __('Até Magic')]];
@endphp

@section('content')
    @unless ($configured)
        <x-alert type="error">{{ __('O config.lua do servidor não está configurado (OT_CANARY_CONFIG). Os valores abaixo podem estar incompletos.') }}</x-alert>
    @endunless

    <x-panel title="{{ __('Informações Gerais') }}" icon="book-open">
        <ul class="space-y-1.5 text-xs">
            @if ($saveTime)<li>{{ __('O server save diário ocorre às') }} <strong>{{ $saveTime }}</strong> ({{ config('ot.server_info.timezone_label') }}).</li>@endif
            <li>{{ __('Tipo de mundo:') }} <strong>{{ $worldType }}</strong>.</li>
            @if ($protectionLevel)<li>{{ __('Jogadores até o level') }} <strong>{{ $protectionLevel }}</strong> {{ __('são protegidos contra ataques de outros jogadores.') }}</li>@endif
            @if ($lowLevelBonus)<li>{{ __('Bônus de experiência de até') }} <strong>{{ $lowLevelBonus }}%</strong> {{ __('para personagens até o level 50.') }}</li>@endif
        </ul>
    </x-panel>

    <x-panel title="{{ __('Rates do Servidor') }}" icon="zap">
        @if ($useStages && $stages)
            <div class="grid gap-3 md:grid-cols-3">
                @foreach ($stageTitles as $key => [$name, $from, $to])
                    @continue(empty($stages[$key]))
                    <x-table>
                        <thead><tr><th>{{ $name }}</th><th class="text-center">{{ $from }}</th><th class="text-center">{{ $to }}</th><th class="text-right">{{ __('Multiplicador') }}</th></tr></thead>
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
                <thead><tr><th>Rate</th><th class="text-right">{{ __('Multiplicador') }}</th></tr></thead>
                <tbody>@foreach ($rates as $label => $v)<tr><td>{{ $label }}</td><td class="text-right font-semibold">{{ $mult($v) }}</td></tr>@endforeach</tbody>
            </x-table>
        @else
            <p class="text-xs text-muted">{{ __('Rates não disponíveis.') }}</p>
        @endif
    </x-panel>

    @if ($house['level'] || $house['period'] || $house['inactivity'] !== null)
        <x-panel :title="__('Casas')" icon="key-round">
            <x-table>
                <tbody>
                    @if ($house['level'])<tr><td>{{ __('Nível necessário para comprar casa') }}</td><td class="text-right font-semibold">{{ $house['level'] }}</td></tr>@endif
                    @if ($house['period'])<tr><td>{{ __('Período do aluguel') }}</td><td class="text-right font-semibold">{{ $house['period'] }}</td></tr>@endif
                    @if ($house['byAccount'] !== null)<tr><td>{{ __('Casa pertence à') }}</td><td class="text-right font-semibold">{{ $house['byAccount'] ? __('Conta') : __('Personagem') }}</td></tr>@endif
                </tbody>
            </x-table>
            @if ($house['inactivity'])
                <p class="mt-2 text-[11px]"><strong>{{ __('Nota:') }}</strong> {{ __('se você ficar offline por mais de') }} {{ $house['inactivity'] }} {{ __('dias, perderá sua casa.') }}</p>
            @endif
            <p class="mt-3 mb-1 text-xs font-semibold">{{ __('Comandos de Casa') }}</p>
            <x-table>
                <thead><tr><th>{{ __('Comando') }}</th><th>{{ __('Descrição') }}</th></tr></thead>
                <tbody>
                    <tr><td class="font-mono"><x-copy value='aleta sio' label="{{ __('Copiar comando') }}" /></td><td>{{ __('Abre a lista de convidados da casa') }}</td></tr>
                    <tr><td class="font-mono"><x-copy value='aleta som' label="{{ __('Copiar comando') }}" /></td><td>{{ __('Abre a lista de sub-donos da casa') }}</td></tr>
                    <tr><td class="font-mono"><x-copy value='aleta grav' label="{{ __('Copiar comando') }}" /></td><td>{{ __('Abre a lista de quem pode abrir a porta em frente') }}</td></tr>
                    <tr><td class="font-mono"><x-copy value='alana sio "nome"' label="{{ __('Copiar comando') }}" /></td><td>{{ __('Expulsa um jogador da casa') }}</td></tr>
                    <tr><td class="font-mono"><x-copy value='alana sio' label="{{ __('Copiar comando') }}" /></td><td>{{ __('Sai da casa') }}</td></tr>
                </tbody>
            </x-table>
        </x-panel>
    @endif

    @if ($stamina['enabled'])
        <x-panel :title="__('Stamina')" icon="hourglass">
            <p class="mb-1 text-xs font-semibold">{{ __('Efeitos de Stamina') }}</p>
            <x-table>
                <thead><tr><th>{{ __('Faixa de Stamina') }}</th><th>{{ __('Efeito') }}</th></tr></thead>
                <tbody>
                    <tr><td>42:00 ~ 39:01</td><td>{{ __('EXP bônus (+50%, só Conta VIP)') }}</td></tr>
                    <tr><td>39:00 ~ 14:01</td><td>{{ __('EXP normal') }}</td></tr>
                    <tr><td>14:00 ~ 00:00</td><td>{{ __('EXP reduzida (-50%)') }}</td></tr>
                </tbody>
            </x-table>
            <p class="mt-3 mb-1 text-xs font-semibold">{{ __('Regeneração') }}</p>
            <x-table>
                <thead><tr><th>{{ __('Condição') }}</th><th>{{ __('Regeneração') }}</th></tr></thead>
                <tbody>
                    <tr><td>{{ __('A cada 3 minutos offline (stamina até 39:00)') }}</td><td>{{ __('+1 minuto') }}</td></tr>
                    <tr><td>{{ __('A cada 6 minutos offline (stamina verde, acima de 39:00)') }}</td><td>{{ __('+1 minuto') }}</td></tr>
                    @if ($stamina['pz'])
                        <tr><td>{{ __('A cada') }} {{ $stamina['orangeDelay'] }} {{ $stamina['orangeDelay'] == 1 ? __('minuto') : __('minutos') }} {{ __('em zona de proteção (até 39:00, VIP)') }}</td><td>+{{ $stamina['pzGain'] }} {{ __(__('minuto')) }}</td></tr>
                        <tr><td>{{ __('A cada') }} {{ $stamina['greenDelay'] }} {{ __('minutos em zona de proteção (verde, VIP)') }}</td><td>+{{ $stamina['pzGain'] }} {{ __(__('minuto')) }}</td></tr>
                    @endif
                    @if ($stamina['trainer'])
                        <tr><td>{{ __('A cada') }} {{ $stamina['trainerDelay'] }} {{ __('minutos atacando um trainer') }}</td><td>+{{ $stamina['trainerGain'] }} {{ __(__('minuto')) }}</td></tr>
                    @endif
                </tbody>
            </x-table>
        </x-panel>
    @endif

    @if ($frags['red'] || $frags['day'])
        <x-panel :title="__('Frags')" icon="skull">
            @unless ($skulls)
                <p class="mb-2 text-[11px]"><strong>{{ __('Nota:') }}</strong> {{ __('este mundo é Optional PvP e não tem sistema de skull.') }}</p>
            @endunless
            <div class="grid gap-3 md:grid-cols-2">
                <x-table>
                    <thead><tr><th>{{ __('Categoria') }}</th><th class="text-right">{{ __('Duração') }}</th></tr></thead>
                    <tbody>
                        @if ($frags['fragHours'])<tr><td>Frag</td><td class="text-right">{{ rtrim(rtrim(App\Support\DisplayNumber::format($frags['fragHours'], 1), '0'), ',') }} {{ __('horas') }}</td></tr>@endif
                        @if ($frags['red'])<tr><td>Red Skull</td><td class="text-right">{{ $frags['red'] }} {{ __('dias') }}</td></tr>@endif
                        @if ($frags['black'])<tr><td>Black Skull</td><td class="text-right">{{ $frags['black'] }} {{ __('dias') }}</td></tr>@endif
                    </tbody>
                </x-table>
                <x-table>
                    <thead><tr><th>{{ __('Kills Necessárias') }}</th><th class="text-center">{{ __('Diário') }}</th><th class="text-center">{{ __('Semanal') }}</th><th class="text-center">{{ __('Mensal') }}</th></tr></thead>
                    <tbody>
                        <tr><td>Red Skull</td><td class="text-center">{{ $frags['day'] }}</td><td class="text-center">{{ $frags['week'] }}</td><td class="text-center">{{ $frags['month'] }}</td></tr>
                        <tr><td>Black Skull</td><td class="text-center">{{ $frags['day'] * 2 }}</td><td class="text-center">{{ $frags['week'] * 2 }}</td><td class="text-center">{{ $frags['month'] * 2 }}</td></tr>
                    </tbody>
                </x-table>
            </div>
        </x-panel>
    @endif
@endsection
