@extends('layouts.admin')

@section('title', 'Health of worlds')

@php($duration = fn (int $minutes) => $minutes < 60 ? $minutes.' min' : intdiv($minutes, 60).' h '.($minutes % 60).' min')

@section('header')
    <x-admin.page-header title="Health of worlds" :crumbs="['Overview' => null]"
        description="Online and if the server responds, portrayed every 5 minutes. Fall = pictures followed without response on the game door." />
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
        <x-alert type="warning" title="There are still no portraits of this world">
            They are recorded by the task <code>ot:snapshot-worlds</code>, every 5 minutes. Check if the scheduler (<code>php artisan schedule:run</code> in cron) is connected to the server.
        </x-alert>
    @elseif ($summary['stale'])
        <x-alert type="warning" title="Retratos parados">
            The last one is from {{ $summary['latest']->taken_at->format('d/m/Y H:i') }}. O agendador do site pode estar desligado; enquanto isso o painel não sabe se o mundo caiu.
        </x-alert>
    @elseif ($summary['downSince'])
        <x-alert type="error" title="{{ $world->name }} está fora do ar">
            The game door hasn't answered since {{ $summary['downSince']->format('d/m H:i') }} ({{ $duration((int) $summary['downSince']->diffInMinutes(now())) }}).
        </x-alert>
    @endif

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Now" icon="users"
            :hint="$summary['latest'] ? 'Retrato de '.$summary['latest']->taken_at->format('H:i') : 'Sem retratos'"
            :alert="(bool) $summary['downSince']">{{ $summary['latest'] ? ($summary['latest']->up ? App\Support\DisplayNumber::format($summary['latest']->online) : 'Fora do ar') : '—' }}</x-admin.kpi>
        <x-admin.kpi label="Pico da semana" icon="trending-up"
            :hint="$summary['peak'] ? $summary['peak']->taken_at->translatedFormat('D, M j H:i') : 'Sem retratos'">{{ $summary['peak'] ? App\Support\DisplayNumber::format($summary['peak']->online) : '—' }}</x-admin.kpi>
        <x-admin.kpi label="Week average" icon="chart-line" hint="Average of all portraits">{{ $summary['average'] === null ? '—' : App\Support\DisplayNumber::format($summary['average']) }}</x-admin.kpi>
        <x-admin.kpi label="Weather in the air (7 days)" icon="activity" :alert="$summary['uptime'] !== null && $summary['uptime'] < 99"
            :hint="$outages->count().' fall(s) in 30 days'">{{ $summary['uptime'] === null ? '—' : App\Support\DisplayNumber::format($summary['uptime'], 2).'%' }}</x-admin.kpi>
    </div>

    <x-admin.card title="Online per hour (24 h)" icon="clock">
        <x-admin.bars :bars="$hourly" label="Pico online per hour in the last 24 hours" unit="online"
            :from="$hourly[0]['label']" :to="end($hourly)['label']" />
    </x-admin.card>

    <x-admin.card title="Peak per day (30 days)" icon="chart-column">
        <x-admin.bars :bars="$daily" label="Online Peak per day in the last 30 days" unit="no pico"
            :from="$daily[0]['label']" :to="end($daily)['label']" />
    </x-admin.card>

    <x-admin.card title="Falls (30 days)" icon="server-crash" flush>
        @if ($outages->isEmpty())
            <x-admin.empty icon="server">No registered fall.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Caiu em</th><th>Voltou em</th><th class="text-right">Duration</th></tr></thead>
                <tbody>
                    @foreach ($outages as $outage)
                        <tr>
                            <td class="whitespace-nowrap">{{ $outage['start']->format('d/m/Y H:i') }}</td>
                            <td class="whitespace-nowrap">@if ($outage['end']){{ $outage['end']->format('d/m/Y H:i') }}@else<x-badge variant="danger" soft>Still out of the air</x-badge>@endif</td>
                            <td class="whitespace-nowrap text-right">{{ $duration($outage['minutes']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <p class="border-t border-line p-3 text-[11px] text-muted">Approximate times: the portrait is done every 5 minutes. No portrait time (site or scheduler stopped) does not enter here.</p>
    </x-admin.card>
@endsection
