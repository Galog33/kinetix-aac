@extends('layouts.admin')

@section('title', __('Aprovações de coins'))

@section('header')
    <x-admin.page-header title="{{ __('Aprovações de coins') }}" :crumbs="[__('Financeiro') => null, 'Coins' => route('admin.coins')]"
        :description="$threshold > 0
            ? __('Ajustes manuais a partir de :threshold coins (dar ou tirar) só valem depois que outra pessoa da equipe aprova. Quem pediu não aprova o próprio pedido.', ['threshold' => App\Support\DisplayNumber::format($threshold)])
            : __('A aprovação de ajustes de coins está desligada (OT_ADMIN_COINS_APPROVAL=0): todo ajuste vale na hora.')" />
@endsection

@section('content')
    <x-alert error="approval" />

    <x-admin.card title="{{ __('Esperando aprovação') }}" icon="badge-check" flush>
        @if ($pending->isEmpty())
            <x-admin.empty icon="badge-check">{{ __('Nenhum ajuste esperando aprovação.') }}</x-admin.empty>
        @else
            <ul class="divide-y divide-line">
                @foreach ($pending as $approval)
                    @php($mine = $approval->requested_by === auth()->id())
                    <li class="space-y-2 p-3 text-xs">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('admin.players.show', ['account' => $approval->account_id, 'tab' => 'coins']) }}" class="rt-link text-sm font-semibold">{{ $approval->account_name }}</a>
                                <span class="text-muted">{{ __('· conta') }} {{ $approval->account_id }}</span>
                                <p class="mt-0.5 text-muted">{{ __('Pedido por') }} <strong class="text-ink">{{ $approval->requester?->name ?? __('equipe') }}</strong> · <x-date :value="$approval->created_at" format="relative" /></p>
                            </div>
                            <x-admin.coin-change :amount="$approval->amount" :type="$approval->coinTypeLabel()" class="text-base" />
                        </div>
                        <p class="rounded bg-surface/40 px-2 py-1.5"><span class="text-muted">{{ __('Motivo:') }}</span> {{ $approval->reason }}</p>

                        @if ($mine)
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($approverCounts[$approval->id] === 0)
                                    <x-alert type="warning" class="w-full">{{ __('Ninguém além de você tem permissão para dar coins, então ninguém pode aprovar este pedido. Dê a permissão a outra pessoa da equipe ou cancele o pedido.') }}</x-alert>
                                @else
                                    <span class="text-muted">{{ __('Você pediu. Outra pessoa da equipe precisa aprovar.') }}</span>
                                @endif
                                <form method="POST" action="{{ route('admin.coins.approvals.cancel', $approval) }}" class="ml-auto" data-confirm="{{ __('Cancelar este pedido? Nada muda na conta.') }}">
                                    @csrf
                                    <x-button variant="secondary" size="sm" icon="x">{{ __('Cancelar pedido') }}</x-button>
                                </form>
                            </div>
                        @elseif ($canDecide)
                            <div class="flex flex-wrap items-start gap-2">
                                <form method="POST" action="{{ route('admin.coins.approvals.approve', $approval) }}"
                                    data-confirm="{{ __($approval->amount > 0 ? 'Dar :amount coins para :account? Vale na hora.' : 'Tirar :amount coins de :account? Vale na hora.', ['amount' => App\Support\DisplayNumber::format(abs($approval->amount)), 'account' => $approval->account_name]) }}"
                                    data-confirm-button="{{ __('Aprovar') }}" data-confirm-variant="success">
                                    @csrf
                                    <x-button variant="success" size="sm" icon="check">{{ __('Aprovar') }}</x-button>
                                </form>
                                <x-disclosure :title="__('Recusar')" class="min-w-0 flex-1">
                                    <form method="POST" action="{{ route('admin.coins.approvals.reject', $approval) }}" class="space-y-2">
                                        @csrf
                                        <x-field name="note" :id="'note-'.$approval->id" label="{{ __('Por que recusar?') }}" maxlength="200" mark="optional" :hint="__('Fica no log de auditoria.')" />
                                        <x-button variant="danger" size="sm" icon="ban">{{ __('Recusar pedido') }}</x-button>
                                    </form>
                                </x-disclosure>
                            </div>
                        @else
                            <p class="text-muted">{{ __('Só quem tem a permissão de dar coins pode aprovar ou recusar.') }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.card>

    <x-admin.card :title="__('Decididos')" icon="history" flush>
        @if ($history->isEmpty())
            <x-admin.empty icon="history">{{ __('Nenhum pedido decidido ainda.') }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr><th>{{ __('Quando') }}</th><th>{{ __('Conta') }}</th><th class="text-right">{{ __('Ajuste') }}</th><th>{{ __('Situação') }}</th><th>{{ __('Pedido por') }}</th><th>{{ __('Decidido por') }}</th><th>{{ __('Motivo') }}</th></tr>
                </thead>
                <tbody>
                    @foreach ($history as $approval)
                        <tr>
                            <td class="whitespace-nowrap"><x-date :value="$approval->decided_at" /></td>
                            <td><a href="{{ route('admin.players.show', ['account' => $approval->account_id, 'tab' => 'coins']) }}" class="rt-link">{{ $approval->account_name }}</a></td>
                            <td class="text-right"><x-admin.coin-change :amount="$approval->amount" /></td>
                            <td><x-badge :variant="$approval->statusVariant()" soft>{{ $approval->statusLabel() }}</x-badge></td>
                            <td>{{ $approval->requester?->name ?? '—' }}</td>
                            <td>{{ $approval->decider?->name ?? '—' }}</td>
                            <td class="max-w-xs whitespace-normal text-muted">
                                {{ $approval->reason }}
                                @if ($approval->decision_note)
                                    <span class="block text-danger">{{ __('Recusa:') }} {{ $approval->decision_note }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($history->hasPages())
            <x-slot:footer><x-pagination :paginator="$history" :label="__('pedidos')" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
