@extends('layouts.admin')

@section('title', __('Saúde dos mundos'))

@php($duration = fn (int $minutes) => $minutes < 60 ? $minutes.' '.__('min') : intdiv($minutes, 60).' h '.($minutes % 60).' '.__('min'))

@section('header')
    <x-admin.page-header title="{{ __('Saúde dos mundos') }}" :crumbs="[__('Visão geral') => null]"
        description="{{ __('Online e se o servidor responde, retratados a cada 5 minutos. Queda = retratos seguidos sem resposta na porta do jogo.') }}" />
@endsection

@section('content')
    @if ($worlds->count() > 1)
        <div class="flex flex-wrap gap-1.5">
            @foreach ($worlds as $item)
                <x-admin.chip :href="route('admin.worlds', ['world' => $item->slug])" :active="$item->id === $world->id">{{ $item->name }}</x-admin.chip>
            @endforeach
        </div>
    @endif

    @if (! $summary['latest'])
        <x-alert type="warning" title="{{ __('Ainda não há retratos deste mundo') }}">
            {{ __('Eles são gravados pela tarefa') }} <code>ot:snapshot-worlds</code>{{ __(', a cada 5 minutos. Confira se o agendador (') }}<code>php artisan schedule:run</code> {{ __('no cron) está ligado no servidor.') }}
        </x-alert>
    @elseif ($summary['stale'])
        <x-alert type="warning" :title="__('Retratos parados')">
            {{ __('O último é de') }} {{ $summary['latest']->taken_at->format('d/m/Y H:i') }}. {{ __('O agendador do site pode estar desligado; enquanto isso o painel não sabe se o mundo caiu.') }}
        </x-alert>
    @elseif ($summary['downSince'])
        <x-alert type="error" :title="__(':name está fora do ar', ['name' => $world->name])">
            {{ __('A porta do jogo não responde desde') }} {{ $summary['downSince']->format('d/m H:i') }} ({{ $duration((int) $summary['downSince']->diffInMinutes(now())) }}).
        </x-alert>
    @endif

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="{{ __('Agora') }}" icon="users"
            :hint="$summary['latest'] ? __('Retrato de :time', ['time' => $summary['latest']->taken_at->format('H:i')]) : __('Sem retratos')"
            :alert="(bool) $summary['downSince']">{{ $summary['latest'] ? ($summary['latest']->up ? App\Support\DisplayNumber::format($summary['latest']->online) : __('Fora do ar')) : '—' }}</x-admin.kpi>
        <x-admin.kpi :label="__('Pico da semana')" icon="trending-up"
            :hint="$summary['peak'] ? $summary['peak']->taken_at->translatedFormat('D, d/m \à\s H:i') : __('Sem retratos')">{{ $summary['peak'] ? App\Support\DisplayNumber::format($summary['peak']->online) : '—' }}</x-admin.kpi>
        <x-admin.kpi label="{{ __('Média da semana') }}" icon="chart-line" hint="{{ __('Média de todos os retratos') }}">{{ $summary['average'] === null ? '—' : App\Support\DisplayNumber::format($summary['average']) }}</x-admin.kpi>
        <x-admin.kpi label="{{ __('Tempo no ar (7 dias)') }}" icon="activity" :alert="$summary['uptime'] !== null && $summary['uptime'] < 99"
            :hint="$outages->count().' '.__('queda(s) em 30 dias')">{{ $summary['uptime'] === null ? '—' : App\Support\DisplayNumber::format($summary['uptime'], 2).'%' }}</x-admin.kpi>
    </div>

    <x-admin.card title="{{ __('Online por hora (24 h)') }}" icon="clock">
        <x-admin.bars :bars="$hourly" label="{{ __('Pico de online por hora nas últimas 24 horas') }}" unit="online"
            :from="$hourly[0]['label']" :to="end($hourly)['label']" />
    </x-admin.card>

    <x-admin.card title="{{ __('Pico por dia (30 dias)') }}" icon="chart-column">
        <x-admin.bars :bars="$daily" label="{{ __('Pico de online por dia nos últimos 30 dias') }}" :unit="__('no pico')"
            :from="$daily[0]['label']" :to="end($daily)['label']" />
    </x-admin.card>

    <x-admin.card title="{{ __('Quedas (30 dias)') }}" icon="server-crash" flush>
        @if ($outages->isEmpty())
            <x-admin.empty icon="server">{{ __('Nenhuma queda registrada.') }}</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>{{ __('Caiu em') }}</th><th>{{ __('Voltou em') }}</th><th class="text-right">{{ __('Duração') }}</th></tr></thead>
                <tbody>
                    @foreach ($outages as $outage)
                        <tr>
                            <td class="whitespace-nowrap">{{ $outage['start']->format('d/m/Y H:i') }}</td>
                            <td class="whitespace-nowrap">@if ($outage['end']){{ $outage['end']->format('d/m/Y H:i') }}@else<x-badge variant="danger" soft>{{ __('Ainda fora do ar') }}</x-badge>@endif</td>
                            <td class="whitespace-nowrap text-right">{{ $duration($outage['minutes']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <p class="border-t border-line p-3 text-[11px] text-muted">{{ __('Horários aproximados: o retrato é feito a cada 5 minutos. Tempo sem retrato nenhum (site ou agendador parado) não entra aqui.') }}</p>
    </x-admin.card>
@endsection
