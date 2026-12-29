@extends('layouts.admin')

@section('title', 'Business reports')

@php
    $money = fn (int $cents) => App\Support\Shop::money($cents);
    $first = $series[0] ?? null;
    $last = $series ? end($series) : null;
@endphp

@section('header')
    <x-admin.page-header title="Business reports" :crumbs="['Financeiro' => null]"
        :description="'De '.App\Support\DisplayDate::format($start, 'date').' to date, compared to the previous period of the same size. '.strtoupper(config('ot.shop.currency')).', only paid requests.'">
        <x-slot:tabs><x-admin.tabs :tabs="$periods" :current="$days" label="Reporting period" /></x-slot:tabs>
        <x-slot:actions><x-button variant="secondary" size="sm" icon="download" :href="route('admin.business.export', ['days' => $days])">Exportar CSV</x-button></x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Receita" icon="trending-up" :hint="$totals['revenue']['trend']">{{ $money($totals['revenue']['value']) }}</x-admin.kpi>
        <x-admin.kpi label="Pedidos pagos" icon="receipt" :hint="'Medium '.$money($totals['average']['value'])"><x-number :value="$totals['orders']['value']" /></x-admin.kpi>
        <x-admin.kpi label="Pagantes" icon="users" :hint="$money($totals['arppu']['value']).' por pagante'"><x-number :value="$totals['payers']['value']" /></x-admin.kpi>
        <x-admin.kpi label="New accounts" icon="user-plus" :hint="$totals['newAccounts']['trend']"><x-number :value="$totals['newAccounts']['value']" /></x-admin.kpi>
    </div>

    <x-admin.card :title="$days > App\Support\BusinessReport::DAILY_UP_TO ? 'Revenue per month' : 'Revenue per day'" icon="chart-column">
        <x-admin.bars :bars="$revenueBars" label="Revenue paid during the period" money :from="$first['short'] ?? null" :to="$last['short'] ?? null" />
        <div class="mt-3 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
            @foreach (['revenue' => 'Receita', 'orders' => 'Pedidos', 'payers' => 'Pagantes', 'average' => 'Medium Ticket'] as $key => $label)
                <p><span class="text-muted">{{ $label }} in the previous period:</span>
                    <span class="font-semibold">{{ in_array($key, ['revenue', 'average'], true) ? $money($totals[$key]['previous']) : App\Support\DisplayNumber::format($totals[$key]['previous']) }}</span></p>
            @endforeach
        </div>
    </x-admin.card>

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
        <x-admin.card title="Quem pagou" icon="wallet">
            @if ($payers['total'] === 0)
                <x-admin.empty icon="wallet">No payments in the period.</x-admin.empty>
            @else
                <ul class="space-y-3 text-xs">
                    <li>
                        <div class="mb-0.5 flex justify-between gap-2"><span class="font-semibold">First purchase <span class="font-normal text-muted">· {{ $payers['new'] }} account(s)</span></span><span>{{ $money($payers['newRevenue']) }}</span></div>
                        <x-progress :value="$payers['new']" :max="$payers['total']" variant="success" />
                    </li>
                    <li>
                        <div class="mb-0.5 flex justify-between gap-2"><span class="font-semibold">They already bought it. <span class="font-normal text-muted">· {{ $payers['returning'] }} account(s)</span></span><span>{{ $money($payers['returningRevenue']) }}</span></div>
                        <x-progress :value="$payers['returning']" :max="$payers['total']" />
                    </li>
                </ul>
            @endif
        </x-admin.card>

        <x-admin.card title="New accounts" icon="user-plus">
            <x-admin.bars :bars="$accountBars" label="Accounts created during the period" unit="contas" :from="$first['short'] ?? null" :to="$last['short'] ?? null" />
            <p class="mt-2 text-xs">
                @if ($conversion['rate'] === null)
                    No account created during the period.
                @else
                    <span class="font-semibold">{{ $conversion['paying'] }} of {{ App\Support\DisplayNumber::format($conversion['created']) }}</span> new accounts ({{ $conversion['rate'] }}They've already bought something.
                @endif
            </p>
        </x-admin.card>
    </div>

    <div class="grid grid-cols-1 gap-3 xl:grid-cols-[3fr_2fr]">
        <x-admin.card title="What you sold" icon="chart-pie" flush>
            @if ($products->isEmpty())
                <x-admin.empty icon="chart-pie">No sale in the period.</x-admin.empty>
            @else
                <x-table scroll>
                    <thead><tr><th>Produto</th><th>Type</th><th>Pedidos</th><th>Receita</th><th class="w-40">Parte</th></tr></thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td class="font-semibold">{{ $product->name }}</td>
                                <td>{{ $product->type }}</td>
                                <td><x-number :value="$product->orders" /></td>
                                <td class="whitespace-nowrap">{{ $money($product->revenue) }}</td>
                                <td><x-progress :value="$product->share" size="sm" :label="$product->share.'%'" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>

        <x-admin.card title="Who else bought it?" icon="crown" flush>
            @if ($topBuyers->isEmpty())
                <x-admin.empty icon="crown">No sale in the period.</x-admin.empty>
            @else
                <x-table scroll>
                    <thead><tr><th>Account</th><th>Pedidos</th><th>Total</th></tr></thead>
                    <tbody>
                        @foreach ($topBuyers as $buyer)
                            <tr>
                                <td><a href="{{ route('admin.players.show', $buyer->account_id) }}" class="rt-link">{{ $buyer->name }}</a></td>
                                <td><x-number :value="$buyer->orders" /></td>
                                <td class="whitespace-nowrap">{{ $money($buyer->revenue) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>
    </div>

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">
        <x-admin.card title="Public" icon="activity" flush>
            <x-table variant="info">
                <tr><th>Accounts that have played in the last 7 days</th><td><x-number :value="$audience['active7']" /></td></tr>
                <tr><th>Accounts they've played in the last 30 days</th><td><x-number :value="$audience['active30']" /></td></tr>
                <tr><th>Average online in the period</th><td>@if ($audience['averageOnline'] === null)—@else<x-number :value="$audience['averageOnline']" />@endif</td></tr>
                <tr><th>Online Peak in the Period</th><td>@if ($audience['peakOnline'] === null)—@else<x-number :value="$audience['peakOnline']" />@endif</td></tr>
            </x-table>
        </x-admin.card>

        <x-admin.card title="Subscriptions" icon="repeat" flush>
            <x-table variant="info">
                <tr><th>Active now</th><td><x-number :value="$subscriptions['active']" /></td></tr>
                <tr><th>They'll cancel at the end of the cycle.</th><td @class(['text-danger' => $subscriptions['cancelling'] > 0])><x-number :value="$subscriptions['cancelling']" /></td></tr>
                <tr><th>Started in the period</th><td><x-number :value="$subscriptions['started']" /></td></tr>
            </x-table>
        </x-admin.card>

        <x-admin.card title="Warning" icon="triangle-alert" flush>
            <x-table variant="info">
                <tr><th>Disputed payments</th><td @class(['text-danger' => $exceptions['disputes'] > 0])><x-number :value="$exceptions['disputes']" />{{ $exceptions['disputedRevenue'] ? ' · '.$money($exceptions['disputedRevenue']) : '' }}</td></tr>
                @forelse ($exceptions['otherCurrencies'] as $currency => $cents)
                    <tr><th>Sales in {{ strtoupper($currency) }} (excluded from total)</th><td>{{ App\Support\Shop::money($cents, $currency) }}</td></tr>
                @empty
                    <tr><th>Sales in other currencies</th><td>None</td></tr>
                @endforelse
            </x-table>
        </x-admin.card>
    </div>
@endsection
