@extends('layouts.app')

@section('title', __('Minhas Assinaturas'))

@php
    $plan = $subscription ? \App\Support\Shop::subscription($subscription->product_id) : null;
    $fmt = fn ($d) => $d->setTimezone(config('app.timezone'))->locale('pt_BR')->translatedFormat('j \d\e M. \d\e Y');
@endphp

@section('content')
    <x-panel title="{{ __('Minhas Assinaturas') }}" icon="refresh">
        <x-status />
        <x-alert error="shop" class="mb-3" />
        <a href="{{ route('account.manage') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />{{ __('Voltar para Conta') }}</a>

        <x-card class="mb-4 flex items-center gap-3">
            <x-icon name="crown" class="w-7 h-7 shrink-0 text-coin" />
            <div>
                <p class="text-sm font-semibold">{{ __('Tempo restante da conta') }}</p>
                <p class="text-[11px] text-muted">
                    @if ($freePremium) {{ __('VIP liberado para todos no servidor') }}
                    @elseif ($vipEndsAt) {{ (int) ceil(now()->diffInDays($vipEndsAt)) }} {{ __('dias de VIP (até') }} {{ $fmt($vipEndsAt) }})
                    @else {{ __('Sem tempo VIP ativo') }}
                    @endif
                </p>
            </div>
        </x-card>

        @if ($subscription)
            <x-card>
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-bold">{{ $plan['name'] ?? $subscription->product_id }}</p>
                        <p class="text-[11px] text-muted">{{ $plan ? $plan['days'].' '.__('dias de VIP por mês').($plan['coins'] ? ' + '.App\Support\DisplayNumber::format($plan['coins']).' '.config('ot.shop.coins_name') : '') : '' }}</p>
                    </div>
                    @if ($plan)<span class="sh-price sh-price-inline">{{ \App\Support\Shop::money($plan['price']) }} / {{ __('mês') }}</span>@endif
                </div>
                <x-table variant="info" class="mt-3">
                    <tbody>
                        <tr><th>{{ __('Situação') }}</th><td class="font-semibold {{ $subscription->status === 'past_due' ? 'text-danger' : 'text-success' }}">{{ $subscription->status === 'past_due' ? __('Pagamento pendente') : __('Ativa') }}</td></tr>
                        @if ($subscription->current_period_end)
                            <tr><th>{{ $subscription->cancel_at_period_end ? __('Termina em') : __('Próxima cobrança') }}</th><td>{{ $fmt($subscription->current_period_end) }}</td></tr>
                        @endif
                        <tr><th>{{ __('Renovação automática') }}</th><td>{{ $subscription->cancel_at_period_end ? __('Cancelada') : __('Ligada') }}</td></tr>
                    </tbody>
                </x-table>
                @unless ($subscription->cancel_at_period_end)
                    <form method="POST" action="{{ route('shop.subscriptions.cancel') }}" class="mt-3 flex justify-center" data-confirm="{{ __('Cancelar a renovação da assinatura? O VIP continua até o fim do período já pago.') }}">
                        @csrf
                        <x-button variant="danger" size="sm">{{ __('Cancelar renovação') }}</x-button>
                    </form>
                @endunless
            </x-card>
        @else
            <x-empty icon="refresh">
                {{ __('Você não tem nenhuma assinatura ativa.') }}
                <x-slot:action><x-button size="sm" :href="route('shop.subscriptions')">{{ __('Ver planos') }}</x-button></x-slot:action>
            </x-empty>
        @endif
    </x-panel>
@endsection
