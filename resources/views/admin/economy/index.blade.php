@extends('layouts.admin')

@section('title', __('Economia'))


@section('header')
    <x-admin.page-header :title="__('Economia')" :crumbs="[__('Financeiro') => null]"
        description="{{ __('De onde as coins nascem, onde são gastas, quanto gold existe e como está o market. Últimos 30 dias, salvo indicação.') }}" />
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="{{ __('Coins criadas no mês') }}" icon="sparkles"
            :hint="$thisMonth['paidShare'] === null ? __('Nenhuma coin criada') : __(':share% vieram de pagamento', ['share' => $thisMonth['paidShare']])"
            :alert="$thisMonth['paidShare'] !== null && $thisMonth['paidShare'] < 50"><x-number :value="$thisMonth['total']" /></x-admin.kpi>
        <x-admin.kpi label="{{ __('Gastas na loja do jogo') }}" icon="shopping-bag" :hint="App\Support\DisplayNumber::format($store['purchases']).' '.__('compras')"><x-number :value="$store['total']" /></x-admin.kpi>
        <x-admin.kpi label="{{ __('Transferidas entre jogadores') }}" icon="repeat" :hint="__(':number transferências', ['number' => App\Support\DisplayNumber::format($transfers['count'])])"><x-number :value="$transfers['total']" /></x-admin.kpi>
        <x-admin.kpi label="{{ __('Alertas de fraude em aberto') }}" icon="shield-alert" :href="route('admin.fraud')" :alert="$openAlerts > 0"
            :hint="$openAlerts ? __('Revise na tela de Antifraude') : __('Nada pendente')"><x-number :value="$openAlerts" /></x-admin.kpi>
    </div>

    <x-admin.card title="{{ __('Coins criadas por mês') }}" icon="sparkles" flush>
        <x-slot:toolbar><span class="text-[11px] text-muted">{{ __('Movimentar coins entre contas (Bazaar, transferências) não cria coins; aqui só entra o que aumenta o total do servidor.') }}</span></x-slot:toolbar>
        <x-table scroll class="min-w-max">
            <thead>
                <tr>
                    <th>{{ __('Mês') }}</th><th class="text-right">{{ __('Receita') }}</th><th class="text-right">{{ __('Vendidas') }}</th><th class="text-right">{{ __('Códigos') }}</th>
                    <th class="text-right">{{ __('Equipe') }}</th><th class="text-right">{{ __('Enquetes') }}</th><th class="text-right">{{ __('Outras') }}</th><th class="text-right">Total</th><th>{{ __('Pagas') }}</th>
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
        <x-slot:footer><p class="text-[11px] text-muted">{{ __('"Outras" são coins dadas por comando do servidor (ADD Coins) ou por scripts. Pouca coin paga no total é sinal de coins sendo criadas sem dinheiro entrando.') }}</p></x-slot:footer>
    </x-admin.card>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <x-admin.card title="{{ __('O que compram na loja do jogo') }}" icon="shopping-bag" flush>
            @if (! $store['top'])
                <x-admin.empty icon="shopping-bag">{{ __('Nenhuma compra na loja do jogo nos últimos 30 dias.') }}</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>{{ __('Produto') }}</th><th class="text-right">{{ __('Compras') }}</th><th class="text-right">Coins</th></tr></thead>
                    <tbody>
                        @foreach ($store['top'] as $item)
                            <tr><td>{{ $item['name'] }}</td><td class="text-right"><x-number :value="$item['count']" /></td><td class="text-right"><x-number :value="$item['coins']" /></td></tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>

        <x-admin.card title="{{ __('Quem mais recebeu coins transferidas') }}" icon="repeat" flush>
            @if (! $transfers['top'])
                <x-admin.empty icon="repeat">{{ __('Nenhuma transferência entre jogadores nos últimos 30 dias.') }}</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>{{ __('Conta') }}</th><th class="text-right">{{ __('Transferências') }}</th><th class="text-right">Coins</th></tr></thead>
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
        <x-admin.card title="{{ __('Gold no banco') }}" icon="landmark" flush>
            <x-slot:toolbar><span class="text-[11px] text-muted"><strong><x-gold :value="$gold['total']" compact /></strong> {{ __('em') }} <x-number :value="$gold['holders']" /> {{ __('personagens. Gold na mochila e no depot não entra.') }}</span></x-slot:toolbar>
            @if (! $gold['top'])
                <x-admin.empty icon="landmark">{{ __('Nenhum personagem com gold no banco.') }}</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>{{ __('Personagem') }}</th><th class="text-right">{{ __('Banco') }}</th></tr></thead>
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

        <x-admin.card title="{{ __('Market: itens mais negociados') }}" icon="scale" flush>
            <x-slot:toolbar><span class="text-[11px] text-muted"><strong><x-number :value="$market['trades']" /></strong> {{ __('vendas movimentando') }} <strong><x-gold :value="$market['volume']" compact /></strong>. {{ __('Variação: preço médio dos últimos 7 dias contra o período anterior.') }}</span></x-slot:toolbar>
            @if (! $market['top'])
                <x-admin.empty icon="scale">{{ __('Nenhuma venda no market nos últimos 30 dias.') }}</x-admin.empty>
            @else
                <x-table scroll class="min-w-max">
                    <thead><tr><th>Item</th><th class="text-right">{{ __('Vendas') }}</th><th class="text-right">{{ __('Gold movimentado') }}</th><th class="text-right">{{ __('Preço médio (7 dias)') }}</th><th>{{ __('Variação') }}</th></tr></thead>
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
