@extends('layouts.admin')

@section('title', 'Char Bazaar')

@php
    $keep = array_filter(['status' => $filter, 'search' => $search, 'vocation' => $vocation, 'ending' => $ending ? 1 : null, 'sort' => $sort === 'end' ? null : $sort], fn ($v) => $v !== null && $v !== '');
    $maxDay = max(1, ...array_column($daily, 'volume'));
    $change = $stats['sold_change'];
@endphp

@section('header')
    <x-admin.page-header title="Char Bazaar" :crumbs="[__('Mercado') => null]" description="{{ __('Leilões de personagens. Os lances são dados no jogo e no site; aqui é só consulta.') }}">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="download" :href="route('admin.bazaar.export', $keep)">{{ __('Exportar CSV') }}</x-button>
            <x-button variant="secondary" size="sm" :href="route('bazaar')" icon="external-link" target="_blank">{{ __('Ver no site') }}</x-button>
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="lock">{{ __('Coins reservadas em lances:') }} <strong><x-number :value="$stats['reserved']" /></strong></x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi :label="__('Em andamento')" icon="gavel" :href="route('admin.bazaar', ['status' => 'active', 'ending' => 1])"
            :hint="__(':number terminam em 24 h', ['number' => App\Support\DisplayNumber::format($stats['ending_soon'])])"><x-number :value="$stats['active']" /></x-admin.kpi>
        <x-admin.kpi label="{{ __('Vendidos no mês') }}" icon="badge-check" :href="route('admin.bazaar', ['status' => 'finished'])"
            :hint="$change === null ? __('Sem base no mês passado') : __(':change% sobre o mesmo período do mês passado', ['change' => ($change >= 0 ? '+' : '').$change])"><x-number :value="$stats['sold_month']" /></x-admin.kpi>
        <x-admin.kpi label="{{ __('Volume do mês') }}" icon="trending-up" :hint="__('Preço médio de :price coins', ['price' => App\Support\DisplayNumber::format($stats['average_month'])])"><x-coin :size="20" /><x-number :value="$stats['volume_month']" /></x-admin.kpi>
        <x-admin.kpi label="{{ __('Coins retiradas no mês') }}" icon="flame" hint="{{ __('Taxas de anúncio + comissão das vendas') }}"><x-coin :size="20" /><x-number :value="$stats['sink_month']" /></x-admin.kpi>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="{{ __('Vendas por dia') }}" icon="chart-column">
            <div class="rt-admin-daybars h-28" role="img" aria-label="{{ __('Volume vendido por dia nos últimos 30 dias') }}">
                @foreach ($daily as $day)
                    <span title="{{ __($day['sold'] === 1 ? ':date: :sold venda, :volume coins' : ':date: :sold vendas, :volume coins', ['date' => $day['date']->format('d/m'), 'sold' => $day['sold'], 'volume' => App\Support\DisplayNumber::format($day['volume'])]) }}" style="height: {{ max(4, round($day['volume'] / $maxDay * 100)) }}%" @class(['is-empty' => $day['sold'] === 0])></span>
                @endforeach
            </div>
            <p class="mt-1 flex justify-between gap-2 text-[10px] text-muted">
                <span><x-date :value="$daily[0]['date']" format="day" /></span>
                <span class="text-center">{{ __('Coins movimentadas em vendas finalizadas. Passe o mouse numa barra para ver o dia.') }}</span>
                <span><x-date :value="end($daily)['date']" format="day" /></span>
            </p>
        </x-admin.card>

        <x-admin.card title="{{ __('Vendas do mês por vocação') }}" icon="users" flush>
            @if (! $byVocation)
                <x-admin.empty icon="users">{{ __('Nenhuma venda neste mês.') }}</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>{{ __('Vocação') }}</th><th class="text-right">{{ __('Vendas') }}</th><th class="text-right">{{ __('Preço médio') }}</th></tr></thead>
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
        <x-admin.card title="{{ __('Contas que negociam muito entre si') }}" icon="repeat-2" flush>
            <x-table scroll class="min-w-max">
                <thead><tr><th>{{ __('Vendedor') }}</th><th>{{ __('Comprador') }}</th><th class="text-right">{{ __('Vendas (90 dias)') }}</th><th class="text-right">Coins</th></tr></thead>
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
                <p class="text-[11px] text-muted">{{ __('A mesma conta comprando várias vezes da mesma conta pode ser normal (amigos, guild), mas também é o jeito mais comum de passar coins ou personagens entre contas. Vale conferir.') }}</p>
            </x-slot:footer>
        </x-admin.card>
    @endif
    @if ($stuck > 0)
        <x-alert type="warning" icon="triangle-alert" :title="__(':stuck :stuck2 em Processando há mais de um dia', ['stuck' => $stuck, 'stuck2' => $stuck === 1 ? __('leilão está') : __('leilões estão')])">
            {{ __('O servidor deveria ter finalizado. Confira se o servidor está rodando e o log dele.') }} <a href="{{ route('admin.bazaar', ['status' => 'processing']) }}" class="rt-link">{{ __('Ver leilões') }}</a>
        </x-alert>
    @endif

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($filters as $key => $f)
                    <x-admin.chip :href="route('admin.bazaar', array_merge($keep, ['status' => $key, 'ending' => null]))" :active="$filter === $key && ! $ending" :count="$f['count']">{{ $f['label'] }}</x-admin.chip>
                    @if ($key === 'active')
                        <x-admin.chip :href="route('admin.bazaar', array_merge($keep, ['status' => 'active', 'ending' => 1]))" :active="$ending" :count="$stats['ending_soon']">{{ __('Terminam em 24 h') }}</x-admin.chip>
                    @endif
                @endforeach
            </div>
            <x-search-bar :action="route('admin.bazaar')" :value="$search" placeholder="{{ __('Personagem, vendedor ou comprador') }}" :keep="['status' => $filter, 'ending' => $ending]" :active="(string) $vocation !== ''">
                <x-select name="vocation" :options="$vocations" :selected="$vocation" placeholder="{{ __('Todas as vocações') }}" aria-label="{{ __('Vocação') }}" class="w-40" />
                <x-select name="sort" :options="$sorts" :selected="$sort" aria-label="{{ __('Ordenar por') }}" class="w-36" />
            </x-search-bar>
        </x-slot:actions>

        @if ($auctions->isEmpty())
            <x-admin.empty icon="store">{{ __('Nenhum leilão nessa situação.') }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('Personagem') }}</th>
                        <th>{{ __('Vendedor') }}</th>
                        <th>{{ __('Maior lance') }}</th>
                        <th class="text-right">{{ __('Lance') }}</th>
                        <th class="text-right">{{ __('Lances') }}</th>
                        <th>{{ __('Término') }}</th>
                        <th>{{ __('Situação') }}</th>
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
                                    <span class="block text-[10px] font-normal text-muted">{{ __('termina') }} <x-date :value="$a->end_at" format="relative" /></span>
                                @endif
                            </td>
                            <td><x-bazaar.status :status="$a->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($auctions->hasPages())
            <x-slot:footer><x-pagination :paginator="$auctions" label="{{ __('leilões') }}" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
