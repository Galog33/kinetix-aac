@extends('layouts.admin')

@section('title', 'Economia')


@section('header')
    <x-admin.page-header title="Economia" :crumbs="['Financeiro' => null]"
        description="Where the coins are born, where they are spent, how much gold there is and how the market is. Last 30 days, unless indicated." />
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Coins created in the month" icon="sparkles"
            :hint="$thisMonth['paidShare'] === null ? 'No coin created' : $thisMonth['paidShare'].'% came from payment'"
            :alert="$thisMonth['paidShare'] !== null && $thisMonth['paidShare'] < 50"><x-number :value="$thisMonth['total']" /></x-admin.kpi>
        <x-admin.kpi label="Spends on the game store" icon="shopping-bag" :hint="App\Support\DisplayNumber::format($store['purchases']).' compras'"><x-number :value="$store['total']" /></x-admin.kpi>
        <x-admin.kpi label="Transferred between players" icon="repeat" :hint="App\Support\DisplayNumber::format($transfers['count']).' transfers'"><x-number :value="$transfers['total']" /></x-admin.kpi>
        <x-admin.kpi label="Open fraud alerts" icon="shield-alert" :href="route('admin.fraud')" :alert="$openAlerts > 0"
            :hint="$openAlerts ? 'Review the Anti-Fraud screen' : 'Nothing pending.'"><x-number :value="$openAlerts" /></x-admin.kpi>
    </div>

    <x-admin.card title="Coins created per month" icon="sparkles" flush>
        <x-slot:toolbar><span class="text-[11px] text-muted">Moving coins between accounts (Bazaar, transfers) does not create coins; only increases in the server total are included here.</span></x-slot:toolbar>
        <x-table scroll class="min-w-max">
            <thead>
                <tr>
                    <th>Month</th><th class="text-right">Receita</th><th class="text-right">Vendidas</th><th class="text-right">Codes</th>
                    <th class="text-right">Team</th><th class="text-right">Polls</th><th class="text-right">Other</th><th class="text-right">Total</th><th>Pagas</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($emission as $row)
                    <tr>
                        <td class="whitespace-nowrap"><x-date :value="$row['month']" format="M/Y" /></td>
                        <td class="text-right">{{ $row['revenue'] }}</td>
                        <td class="text-right"><x-number :value="$row['sold']" /></td>
                        <td class="text-right"><x-number :value="$row['codes']" /></td>
                        <td class="text-right"><x-number :value="$row['staff']" /></td>
                        <td class="text-right"><x-number :value="$row['polls']" /></td>
                        <td class="text-right"><x-number :value="$row['other']" /></td>
                        <td class="text-right font-semibold"><x-number :value="$row['total']" /></td>
                        <td>
                            @if ($row['paidShare'] === null)
                                <span class="text-muted">—</span>
                            @else
                                <x-badge :variant="$row['paidShare'] >= 80 ? 'success' : ($row['paidShare'] >= 50 ? 'warning' : 'danger')" soft>{{ $row['paidShare'] }}%</x-badge>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <x-slot:footer><p class="text-[11px] text-muted">"Others" are coins given by server command (ADD Coins) or scripts. Few coin paid in total is a sign of coins being created without cash entering.</p></x-slot:footer>
    </x-admin.card>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <x-admin.card title="What do you buy at the game store?" icon="shopping-bag" flush>
            @if (! $store['top'])
                <x-admin.empty icon="shopping-bag">No purchases at the game store in the last 30 days.</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>Produto</th><th class="text-right">Shopping</th><th class="text-right">Coins</th></tr></thead>
                    <tbody>
                        @foreach ($store['top'] as $item)
                            <tr><td>{{ $item['name'] }}</td><td class="text-right"><x-number :value="$item['count']" /></td><td class="text-right"><x-number :value="$item['coins']" /></td></tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>

        <x-admin.card title="Who else has been transferred?" icon="repeat" flush>
            @if (! $transfers['top'])
                <x-admin.empty icon="repeat">No transfers between players in the last 30 days.</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>Account</th><th class="text-right">Transfers</th><th class="text-right">Coins</th></tr></thead>
                    <tbody>
                        @foreach ($transfers['top'] as $row)
                            <tr>
                                <td>@can('players.view')<a href="{{ route('admin.players.show', $row['account_id']) }}" class="rt-link">{{ $row['name'] ?? '#'.$row['account_id'] }}</a>@else{{ $row['name'] ?? '#'.$row['account_id'] }}@endcan</td>
                                <td class="text-right"><x-number :value="$row['count']" /></td>
                                <td class="text-right"><x-number :value="$row['coins']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_2fr]">
        <x-admin.card title="Gold in the bank" icon="landmark" flush>
            <x-slot:toolbar><span class="text-[11px] text-muted"><strong><x-gold :value="$gold['total']" compact /></strong> em <x-number :value="$gold['holders']" /> Gold in the backpack and in the depot doesn't go in.</span></x-slot:toolbar>
            @if (! $gold['top'])
                <x-admin.empty icon="landmark">No golden characters on the bench.</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>Character</th><th class="text-right">Bank</th></tr></thead>
                    <tbody>
                        @foreach ($gold['top'] as $p)
                            <tr>
                                <td>@can('players.view')<a href="{{ route('admin.players.show', $p->account_id) }}" class="rt-link">{{ $p->name }}</a>@else{{ $p->name }}@endcan</td>
                                <td class="text-right"><x-gold :value="$p->balance" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>

        <x-admin.card title="Market: more traded items" icon="scale" flush>
            <x-slot:toolbar><span class="text-[11px] text-muted"><strong><x-number :value="$market['trades']" /></strong> moving sales <strong><x-gold :value="$market['volume']" compact /></strong>. Change: average price over the last seven days compared with the previous period.</span></x-slot:toolbar>
            @if (! $market['top'])
                <x-admin.empty icon="scale">No market sale in the last 30 days.</x-admin.empty>
            @else
                <x-table scroll class="min-w-max">
                    <thead><tr><th>Item</th><th class="text-right">Sales</th><th class="text-right">Gold movimentado</th><th class="text-right">Average price (7 days)</th><th>Difference</th></tr></thead>
                    <tbody>
                        @foreach ($market['top'] as $item)
                            <tr>
                                <td>{{ $item['name'] }}</td>
                                <td class="text-right"><x-number :value="$item['trades']" /></td>
                                <td class="text-right"><x-gold :value="$item['volume']" compact /></td>
                                <td class="text-right"><x-gold :value="$item['recent']" /></td>
                                <td>
                                    @if ($item['change'] === null)
                                        <span class="text-muted">—</span>
                                    @else
                                        <x-badge :variant="abs($item['change']) >= 100 ? 'danger' : (abs($item['change']) >= 30 ? 'warning' : 'neutral')" soft>{{ $item['change'] > 0 ? '+' : '' }}{{ $item['change'] }}%</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>
    </div>
@endsection
