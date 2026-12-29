@extends('layouts.admin')

@section('title', 'Char Bazaar')

@php
    $keep = array_filter(['status' => $filter, 'search' => $search, 'vocation' => $vocation, 'ending' => $ending ? 1 : null, 'sort' => $sort === 'end' ? null : $sort], fn ($v) => $v !== null && $v !== '');
    $maxDay = max(1, ...array_column($daily, 'volume'));
    $change = $stats['sold_change'];
@endphp

@section('header')
    <x-admin.page-header title="Char Bazaar" :crumbs="['Mercado' => null]" description="Character auctions. The bids are given in the game and on the site; here it is only query.">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="download" :href="route('admin.bazaar.export', $keep)">Exportar CSV</x-button>
            <x-button variant="secondary" size="sm" :href="route('bazaar')" icon="external-link" target="_blank">Ver no site</x-button>
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="lock">Coins reservadas em lances: <strong><x-number :value="$stats['reserved']" /></strong></x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Em andamento" icon="gavel" :href="route('admin.bazaar', ['status' => 'active', 'ending' => 1])"
            :hint="App\Support\DisplayNumber::format($stats['ending_soon']).' terminam em 24 h'"><x-number :value="$stats['active']" /></x-admin.kpi>
        <x-admin.kpi label="Sold in the month" icon="badge-check" :href="route('admin.bazaar', ['status' => 'finished'])"
            :hint="$change === null ? 'No basis last month' : ($change >= 0 ? '+' : '').$change.'% over the same period last month'"><x-number :value="$stats['sold_month']" /></x-admin.kpi>
        <x-admin.kpi label="Volume of month" icon="trending-up" :hint="'Average price of '.App\Support\DisplayNumber::format($stats['average_month']).' coins'"><x-coin :size="20" /><x-number :value="$stats['volume_month']" /></x-admin.kpi>
        <x-admin.kpi label="Coins withdrawn in the month" icon="flame" hint="Advertising fees + sales commission"><x-coin :size="20" /><x-number :value="$stats['sink_month']" /></x-admin.kpi>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="Sales per day" icon="chart-column">
            <div class="rt-admin-daybars h-28" role="img" aria-label="Volume sold per day in the last 30 days">
                @foreach ($daily as $day)
                    <span title="{{ $day['date']->format('d/m') }}: {{ $day['sold'] }} {{ $day['sold'] === 1 ? 'venda' : 'vendas' }}, {{ App\Support\DisplayNumber::format($day['volume']) }} coins" style="height: {{ max(4, round($day['volume'] / $maxDay * 100)) }}%" @class(['is-empty' => $day['sold'] === 0])></span>
                @endforeach
            </div>
            <p class="mt-1 flex justify-between gap-2 text-[10px] text-muted">
                <span><x-date :value="$daily[0]['date']" format="day" /></span>
                <span class="text-center">Busy Coins on finished sales. Pass your mouse on a bar to see the day.</span>
                <span><x-date :value="end($daily)['date']" format="day" /></span>
            </p>
        </x-admin.card>

        <x-admin.card title="Sales of the month by vocation" icon="users" flush>
            @if (! $byVocation)
                <x-admin.empty icon="users">No sale this month.</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>Vocation</th><th class="text-right">Sales</th><th class="text-right">Average price</th></tr></thead>
                    <tbody>
                        @foreach ($byVocation as $row)
                            <tr>
                                <td class="font-semibold">{{ $row['label'] }}</td>
                                <td class="text-right"><x-number :value="$row['sold']" /></td>
                                <td class="whitespace-nowrap text-right"><x-coin :size="14" /><x-number :value="$row['average']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>
    </div>

    @if ($pairs->isNotEmpty())
        <x-admin.card title="Accounts that negotiate a lot with each other" icon="repeat-2" flush>
            <x-table scroll class="min-w-max">
                <thead><tr><th>Vendedor</th><th>Comprador</th><th class="text-right">Sales (90 days)</th><th class="text-right">Coins</th></tr></thead>
                <tbody>
                    @foreach ($pairs as $pair)
                        <tr>
                            <td><a href="{{ route('admin.players.show', ['account' => $pair->seller_account_id, 'tab' => 'bazaar']) }}" class="rt-link">{{ $pair->seller_name ?? '#'.$pair->seller_account_id }}</a></td>
                            <td><a href="{{ route('admin.players.show', ['account' => $pair->bidder_account_id, 'tab' => 'bazaar']) }}" class="rt-link">{{ $pair->bidder_name ?? '#'.$pair->bidder_account_id }}</a></td>
                            <td class="text-right font-semibold">{{ $pair->total }}</td>
                            <td class="whitespace-nowrap text-right"><x-coin :size="14" /><x-number :value="$pair->volume" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <x-slot:footer>
                <p class="text-[11px] text-muted">The same account buying multiple times from the same account may be normal (friends, guild), but it is also the most common way to pass coins or characters between accounts.</p>
            </x-slot:footer>
        </x-admin.card>
    @endif
    @if ($stuck > 0)
        <x-alert type="warning" icon="triangle-alert" title="{{ $stuck }} {{ $stuck === 1 ? 'auction is' : 'auctions are' }} em Processando há mais de um dia">
            The server should have finished. Check if the server is running and its log. <a href="{{ route('admin.bazaar', ['status' => 'processing']) }}" class="rt-link">View auctions</a>
        </x-alert>
    @endif

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($filters as $key => $f)
                    <x-admin.chip :href="route('admin.bazaar', array_merge($keep, ['status' => $key, 'ending' => null]))" :active="$filter === $key && ! $ending" :count="$f['count']">{{ $f['label'] }}</x-admin.chip>
                    @if ($key === 'active')
                        <x-admin.chip :href="route('admin.bazaar', array_merge($keep, ['status' => 'active', 'ending' => 1]))" :active="$ending" :count="$stats['ending_soon']">Terminam em 24 h</x-admin.chip>
                    @endif
                @endforeach
            </div>
            <x-search-bar :action="route('admin.bazaar')" :value="$search" placeholder="Character, seller or buyer" :keep="['status' => $filter, 'ending' => $ending]" :active="(string) $vocation !== ''">
                <x-select name="vocation" :options="$vocations" :selected="$vocation" placeholder="All vocations" aria-label="Vocation" class="w-40" />
                <x-select name="sort" :options="$sorts" :selected="$sort" aria-label="Sort By" class="w-36" />
            </x-search-bar>
        </x-slot:actions>

        @if ($auctions->isEmpty())
            <x-admin.empty icon="store">No auctions in this situation.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Character</th>
                        <th>Vendedor</th>
                        <th>Maior lance</th>
                        <th class="text-right">Lance</th>
                        <th class="text-right">Lances</th>
                        <th>End</th>
                        <th>Situation</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($auctions as $a)
                        <tr data-href="{{ route('admin.bazaar.show', $a->id) }}" class="cursor-pointer">
                            <td class="text-muted">{{ $a->id }}</td>
                            <td>
                                <a href="{{ route('admin.bazaar.show', $a->id) }}" class="rt-link font-semibold">{{ $a->name }}</a>
                                <x-character.summary :vocation="(int) $a->vocation" :level="$a->level" class="block text-[10px] text-muted" />
                            </td>
                            <td>{{ $a->seller_name ?? '—' }}</td>
                            <td>{{ $a->bidder_name ?? '—' }}</td>
                            <td class="whitespace-nowrap text-right font-semibold"><x-coin :size="14" /><x-number :value="$a->bid_value" /></td>
                            <td class="text-right">{{ $a->bids }}</td>
                            @php($left = (int) $a->end_at - time())
                            <td @class(['whitespace-nowrap', 'font-semibold text-danger' => (int) $a->status === 1 && $left > 0 && $left < 3600])>
                                <x-date :value="$a->end_at" />
                                @if ((int) $a->status === 1 && $left > 0)
                                    <span class="block text-[10px] font-normal text-muted">termina <x-date :value="$a->end_at" format="relative" /></span>
                                @endif
                            </td>
                            <td><x-bazaar.status :status="$a->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($auctions->hasPages())
            <x-slot:footer><x-pagination :paginator="$auctions" label="auctions" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
