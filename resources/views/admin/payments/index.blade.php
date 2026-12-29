@extends('layouts.admin')

@section('title', __('Pagamentos'))

@section('header')
    <x-admin.page-header title="{{ __('Pagamentos') }}" :crumbs="[__('Financeiro') => null]" description="{{ __('Pedidos da loja, códigos de resgate e assinaturas.') }}">
        <x-slot:meta>
            <x-admin.meta icon="calendar">{{ __('Mês passado:') }} <strong>{{ $revenue['lastMonth'] }}</strong></x-admin.meta>
            <x-admin.meta icon="wallet">{{ __('Desde o início:') }} <strong>{{ $revenue['total'] }}</strong></x-admin.meta>
        </x-slot:meta>
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="download" :href="route('admin.payments.export', request()->query())">{{ __('Exportar CSV') }}</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    @php
        $maxDay = max(1, ...array_column($daily, 'cents'));
        $change = $revenue['change'];
        $pastDue = $subscriptions->where('status', 'past_due')->count();
    @endphp
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="{{ __('Receita do mês') }}" icon="trending-up"
            :hint="$change === null ? __('Sem base no mês passado') : __(':change% sobre o mesmo período do mês passado', ['change' => ($change >= 0 ? '+' : '').$change])">{{ $revenue['month'] }}</x-admin.kpi>
        <x-admin.kpi label="{{ __('Pedidos pagos no mês') }}" icon="receipt" :hint="$revenue['average'] ? __('Ticket médio de :average', ['average' => $revenue['average']]) : __('Nenhum pedido pago ainda')">{{ $revenue['monthOrders'] }}</x-admin.kpi>
        <x-admin.kpi label="{{ __('Pagamentos concluídos') }}" icon="badge-check"
            :hint="$revenue['conversion'] === null ? __('Sem pedidos nos últimos 30 dias') : __('Dos pedidos dos últimos 30 dias')">{{ $revenue['conversion'] === null ? '—' : $revenue['conversion'].'%' }}</x-admin.kpi>
        <x-admin.kpi :label="__('Assinaturas ativas')" icon="repeat" href="#assinaturas"
            :hint="$pastDue ? __(':number com pagamento atrasado', ['number' => $pastDue]) : __('Nenhuma atrasada')" :alert="$pastDue > 0">{{ $subscriptions->count() }}</x-admin.kpi>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="{{ __('Receita por dia') }}" icon="chart-column">
            <div class="rt-admin-daybars h-28" role="img" aria-label="{{ __('Receita paga por dia nos últimos 30 dias') }}">
                @foreach ($daily as $day)
                    <span title="{{ $day['date']->format('d/m') }}: {{ App\Support\Shop::money($day['cents']) }}" style="height: {{ max(4, round($day['cents'] / $maxDay * 100)) }}%" @class(['is-empty' => $day['cents'] === 0])></span>
                @endforeach
            </div>
            <p class="mt-1 flex justify-between gap-2 text-[10px] text-muted">
                <span><x-date :value="$daily[0]['date']" format="day" /></span>
                <span class="text-center">{{ __('Últimos 30 dias, em') }} {{ strtoupper(config('ot.shop.currency')) }}. {{ __('Passe o mouse numa barra para ver o valor.') }}</span>
                <span><x-date :value="end($daily)['date']" format="day" /></span>
            </p>
        </x-admin.card>

        <x-admin.card title="{{ __('O que vendeu no mês') }}" icon="chart-pie">
            @if ($byType->isEmpty())
                <x-admin.empty icon="chart-pie">{{ __('Nenhuma venda neste mês.') }}</x-admin.empty>
            @else
                <ul class="space-y-2.5">
                    @foreach ($byType as $row)
                        @php($pct = $monthCents ? round($row->cents / $monthCents * 100) : 0)
                        <li>
                            <div class="mb-0.5 flex justify-between gap-2 text-xs">
                                <span class="font-semibold">{{ $types[$row->product_type] ?? $row->product_type }} <span class="font-normal text-muted">· {{ $row->orders }} {{ $row->orders == 1 ? __('pedido') : __('pedidos') }}</span></span>
                                <span class="whitespace-nowrap">{{ App\Support\Shop::money((int) $row->cents) }} <span class="text-muted">({{ $pct }}%)</span></span>
                            </div>
                            <x-progress :value="$pct" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-admin.card>
    </div>

    @if (($counts['uncredited'] ?? 0) > 0 && $filter !== 'uncredited')
        <x-alert type="warning" icon="clock" title="{{ $counts['uncredited'] }} {{ $counts['uncredited'] === 1 ? __('pedido pago ainda não foi creditado') : __('pedidos pagos ainda não foram creditados') }}">
            {{ __('Normalmente é VIP esperando a conta sair do jogo.') }} <a href="{{ route('admin.payments', ['status' => 'uncredited']) }}" class="rt-link">{{ __('Ver pedidos') }}</a>
        </x-alert>
    @endif

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.payments', array_filter(['type' => $type, 'search' => $search, 'from' => $from, 'to' => $to]))" :active="$filter === ''" :count="$counts['all']">{{ __('Todos') }}</x-admin.chip>
                @foreach ($filters as $key => $label)
                    <x-admin.chip :href="route('admin.payments', array_filter(['status' => $key, 'type' => $type, 'search' => $search, 'from' => $from, 'to' => $to]))" :active="$filter === $key"
                        :count="$counts[$key] ?? 0" :alert="$key === 'uncredited'">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <x-search-bar :action="route('admin.payments')" :value="$search" placeholder="{{ __('Pedido, produto ou conta') }}" input-class="w-52" :keep="['status' => $filter]" :active="$from || $to || $type">
                <x-input type="date" name="from" :value="$from" :aria-label="__('Criados a partir de')" :data-tooltip="__('Criados a partir de')" class="w-36" />
                <span class="text-[11px] text-muted">{{ __('até') }}</span>
                <x-input type="date" name="to" :value="$to" aria-label="{{ __('Criados até') }}" :data-tooltip="__('Criados até')" class="w-36" />
                <x-select name="type" :options="$types" :selected="$type" placeholder="{{ __('Todos os produtos') }}" :aria-label="__('Produto')" class="w-44" />
            </x-search-bar>
        </x-slot:actions>

        @if ($orders->isEmpty())
            <x-admin.empty icon="receipt">{{ __('Nenhum pedido encontrado com esses filtros.') }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('Data') }}</th>
                        <th>{{ __('Conta') }}</th>
                        <th>{{ __('Produto') }}</th>
                        <th class="text-right">{{ __('Valor') }}</th>
                        <th>{{ __('Situação') }}</th>
                        <th>{{ __('Crédito') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr data-href="{{ route('admin.payments.show', $order) }}" class="cursor-pointer">
                            <td><a href="{{ route('admin.payments.show', $order) }}" class="rt-link">{{ $order->id }}</a></td>
                            <td class="whitespace-nowrap"><x-date :value="$order->created_at" /></td>
                            <td><a href="{{ route('admin.players.show', ['account' => $order->account_id, 'tab' => 'payments']) }}" class="rt-link">{{ $accounts[$order->account_id] ?? '#'.$order->account_id }}</a></td>
                            <td>
                                {{ $order->product_name }}
                                <span class="block text-[10px] text-muted">{{ $types[$order->product_type] ?? $order->product_type }}</span>
                            </td>
                            <td class="whitespace-nowrap text-right font-semibold">{{ App\Support\Shop::money((int) $order->amount, $order->currency) }}</td>
                            <td><x-shop.order-status :order="$order" /></td>
                            <td class="whitespace-nowrap">
                                @if ($order->status !== 'paid' || (! $order->coins && ! $order->vip_days))
                                    <span class="text-muted">—</span>
                                @elseif ($order->awaitingCredit())
                                    <x-badge variant="danger" soft icon="clock">{{ __('Falta creditar') }}</x-badge>
                                @else
                                    <x-badge variant="success" soft icon="check">{{ __('Creditado') }}</x-badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($orders->hasPages())
            <x-slot:footer><x-pagination :paginator="$orders" :label="__(__('pedidos'))" /></x-slot:footer>
        @endif
    </x-admin.card>

    <x-admin.card :title="__('Assinaturas ativas')" icon="repeat" flush id="assinaturas">
        @if ($subscriptions->isEmpty())
            <x-admin.empty icon="repeat">{{ __('Nenhuma assinatura ativa.') }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead><tr><th>{{ __('Conta') }}</th><th>{{ __('Plano') }}</th><th>{{ __('Situação') }}</th><th>{{ __('Próxima cobrança') }}</th></tr></thead>
                <tbody>
                    @foreach ($subscriptions as $sub)
                        <tr>
                            <td><a href="{{ route('admin.players.show', ['account' => $sub->account_id, 'tab' => 'payments']) }}" class="rt-link">{{ $subscriptionAccounts[$sub->account_id] ?? '#'.$sub->account_id }}</a></td>
                            <td>{{ App\Support\Shop::subscription($sub->product_id)['name'] ?? $sub->product_id }}</td>
                            <td>
                                @if ($sub->status === 'past_due')<x-badge variant="danger" soft>{{ __('Pagamento atrasado') }}</x-badge>
                                @elseif ($sub->cancel_at_period_end)<x-badge variant="warning" soft>{{ __('Cancela no fim do período') }}</x-badge>
                                @else<x-badge variant="success" soft>{{ __('Ativa') }}</x-badge>@endif
                            </td>
                            <td class="whitespace-nowrap"><x-date :value="$sub->current_period_end" format="date" empty="—" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>
@endsection
