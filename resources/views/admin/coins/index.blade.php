@extends('layouts.admin')

@section('title', 'Coins')

@php
    $keep = array_filter(['direction' => $direction, 'source' => $source, 'coin_type' => $coin_type, 'search' => $search, 'from' => $from, 'to' => $to, 'large' => $large ? 1 : null]);
    $maxDay = max(1, ...array_map(fn ($d) => max($d['in'], $d['out']), $daily));
@endphp

@section('header')
    <x-admin.page-header title="Coins" :crumbs="['Financeiro' => null]" description="Coins extract from all accounts: store, Char Bazaar and staff adjustments.">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="download" :href="route('admin.coins.export', $keep)">Exportar CSV</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="In circulation" icon="coins" :hint="App\Support\DisplayNumber::format($totals['holders']).($totals['holders'] === 1 ? ' balance account' : ' balance accounts')"><x-number :value="$totals['transferable'] + $totals['coins']" /></x-admin.kpi>
        <x-admin.kpi label="Transferable" icon="repeat" :hint="App\Support\DisplayNumber::format($totals['reserved']).' reservadas em lances do Bazaar'"><x-number :value="$totals['transferable']" /></x-admin.kpi>
        <x-admin.kpi label="Balance of the month" icon="arrow-down-up" :hint="'+'.App\Support\DisplayNumber::format($totals['month_in']).' entraram · −'.App\Support\DisplayNumber::format($totals['month_out']).' They\'re out.'">{{ ($totals['month_in'] >= $totals['month_out'] ? '+' : '−').App\Support\DisplayNumber::format(abs($totals['month_in'] - $totals['month_out'])) }}</x-admin.kpi>
        <x-admin.kpi label="Staff adjustments in the month" icon="shield-check" :href="route('admin.coins', ['source' => 'staff'])"
            :hint="'+'.App\Support\DisplayNumber::format($totals['staff_given']).' dadas · −'.App\Support\DisplayNumber::format($totals['staff_taken']).' tiradas'"><x-number :value="$totals['staff_count']" /></x-admin.kpi>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="Entrances and exits per day" icon="chart-column">
            <div class="rt-admin-flowbars" role="img" aria-label="Coins that went in and out a day in the last 30 days">
                @foreach ($daily as $day)
                    <span title="{{ $day['date']->format('d/m') }}: +{{ App\Support\DisplayNumber::format($day['in']) }} / −{{ App\Support\DisplayNumber::format($day['out']) }}">
                        <i class="is-in" style="height: {{ round($day['in'] / $maxDay * 100) }}%"></i>
                        <i class="is-out" style="height: {{ round($day['out'] / $maxDay * 100) }}%"></i>
                    </span>
                @endforeach
            </div>
            <p class="mt-1 flex justify-between gap-2 text-[10px] text-muted">
                <span><x-date :value="$daily[0]['date']" format="day" /></span>
                <span class="flex items-center gap-3">
                    <span class="flex items-center gap-1"><i class="rt-admin-flowbars-key is-in"></i>Inputs</span>
                    <span class="flex items-center gap-1"><i class="rt-admin-flowbars-key is-out"></i>Outputs</span>
                </span>
                <span><x-date :value="end($daily)['date']" format="day" /></span>
            </p>
        </x-admin.card>

        <x-admin.card title="Where they came from this month" icon="chart-pie" flush>
            @if (! $flow)
                <x-admin.empty icon="coins">No movement this month.</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>Origem</th><th class="text-right">Entrou</th><th class="text-right">Saiu</th></tr></thead>
                    <tbody>
                        @foreach ($flow as $row)
                            <tr data-href="{{ route('admin.coins', ['source' => $row['source'], 'from' => now()->startOfMonth()->format('Y-m-d')]) }}" class="cursor-pointer">
                                <td><a href="{{ route('admin.coins', ['source' => $row['source'], 'from' => now()->startOfMonth()->format('Y-m-d')]) }}" class="rt-link">{{ $row['label'] }}</a></td>
                                <td class="whitespace-nowrap text-right text-success">+<x-number :value="$row['in']" /></td>
                                <td class="whitespace-nowrap text-right text-danger">−<x-number :value="$row['out']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="Extrato" icon="list" flush class="min-w-0">
            <x-slot:toolbar>
                <div class="mr-auto flex flex-wrap gap-1.5">
                    <x-admin.chip :href="route('admin.coins', array_merge($keep, ['direction' => null]))" :active="$direction === ''">Tudo</x-admin.chip>
                    @foreach (App\Support\CoinLedger::DIRECTIONS as $key => $label)
                        <x-admin.chip :href="route('admin.coins', array_merge($keep, ['direction' => $key]))" :active="$direction === $key">{{ $label }}</x-admin.chip>
                    @endforeach
                    <x-admin.chip :href="route('admin.coins', array_merge($keep, ['large' => $large ? null : 1]))" :active="$large" alert><x-number :value="App\Support\CoinLedger::LARGE" />+</x-admin.chip>
                </div>
                <x-search-bar :action="route('admin.coins')" :value="$search" placeholder="Account or description" input-class="w-44" :keep="['direction' => $direction, 'large' => $large]" :active="$from || $to || $source || $coin_type">
                    <x-input type="date" name="from" :value="$from" aria-label="A partir de" data-tooltip="A partir de" class="w-36" />
                    <x-input type="date" name="to" :value="$to" aria-label="Until" data-tooltip="Until" class="w-36" />
                    <x-select name="source" :options="$sources" :selected="$source" placeholder="All origins" aria-label="Origem" class="w-44" />
                    <x-select name="coin_type" :options="App\Support\CoinLedger::COIN_TYPES" :selected="$coin_type" placeholder="All types" aria-label="Coin type" class="w-44" />
                </x-search-bar>
            </x-slot:toolbar>
            <x-admin.coin-ledger :rows="$ledger" />
            @if ($ledger->hasPages())
                <x-slot:footer><x-pagination :paginator="$ledger" label="movements" /></x-slot:footer>
            @endif
        </x-admin.card>

        <div class="space-y-4">
            @if ($canAdjust)
                <x-admin.card title="Ajustar coins" icon="coins">
                    @if ($pendingApprovals)
                        <x-alert type="warning" class="mb-3">
                            <x-number :value="$pendingApprovals" /> {{ $pendingApprovals === 1 ? 'ajuste esperando' : 'ajustes esperando' }} That's okay.
                            <a href="{{ route('admin.coins.approvals') }}" class="font-semibold text-link underline">View requests</a>
                        </x-alert>
                    @endif
                    <x-admin.coin-adjust-form :threshold="$approvalThreshold" />
                </x-admin.card>
            @endif

            <x-admin.card title="Last staff adjustments" icon="shield-check" flush>
                @if ($adjustments->isEmpty())
                    <x-admin.empty icon="shield-check">No adjustment made by the staff.</x-admin.empty>
                @else
                    <ul class="divide-y divide-line text-xs">
                        @foreach ($adjustments as $log)
                            @php($amount = (int) ($log->data['amount'] ?? 0))
                            <li class="px-3 py-2">
                                <div class="flex justify-between gap-2">
                                    <a href="{{ route('admin.players.show', ['account' => $log->target_id, 'tab' => 'coins']) }}" class="rt-link truncate font-semibold">{{ $log->target_label }}</a>
                                    <span @class(['shrink-0 font-semibold', 'text-success' => $amount > 0, 'text-danger' => $amount < 0])>{{ $amount > 0 ? '+' : '−' }}<x-number :value="abs($amount)" /> <span class="font-normal text-muted">{{ mb_strtolower($log->data['coin_type'] ?? '') }}</span></span>
                                </div>
                                <p class="truncate text-[11px] text-muted" title="{{ $log->reason }}">{{ $log->actor?->name ?? 'Team' }} · <x-date :value="$log->created_at" format="relative" /> · {{ $log->reason }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @can('audit.view')
                    <x-slot:footer><a href="{{ route('admin.audit', ['action' => 'coins.adjust']) }}" class="rt-link text-[11px]">View all in audit log</a></x-slot:footer>
                @endcan
            </x-admin.card>

            <x-admin.card title="Maiores saldos" icon="trophy" flush>
                <x-table>
                    <tbody>
                        @foreach ($richest as $row)
                            <tr>
                                <td class="text-muted">{{ $loop->iteration }}</td>
                                <td><a href="{{ route('admin.players.show', ['account' => $row->id, 'tab' => 'coins']) }}" class="rt-link">{{ $row->name }}</a></td>
                                <td class="whitespace-nowrap text-right" title="{{ App\Support\DisplayNumber::format($row->coins_transferable) }} transferable · {{ App\Support\DisplayNumber::format($row->coins) }} non-transferable">
                                    <span class="font-semibold"><x-coin :size="14" /><x-number :value="$row->total" /></span>
                                    <span class="block text-[10px] text-muted"><x-number :value="$row->coins_transferable" /> transf.</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </x-admin.card>
        </div>
    </div>
@endsection
