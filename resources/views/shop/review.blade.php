@extends('layouts.app')

@section('title', __('Revisar Compra'))

@section('content')
    <x-alert error="shop" class="mb-3" />

    <x-panel title="{{ __('Revisar Compra') }}" icon="coins">
        <x-slot:actions><x-button size="sm" :href="$item['type'] === 'subscription' ? route('shop.subscriptions') : route('shop')">{{ __('Voltar') }}</x-button></x-slot:actions>
        <x-shop.not-configured :configured="$configured" />
        <x-steps :steps="[__('Escolher'), __('Revisar'), __('Pagamento')]" :current="2" label="{{ __('Etapas da compra') }}" class="mb-4" />

        <x-table variant="info" class="mb-3">
            <tbody>
                <tr><th>{{ __('Produto') }}</th><td class="font-semibold">{{ $item['name'] }}</td></tr>
                @if ($item['coins'])<tr><th>{{ config('ot.shop.coins_name') }}</th><td><span class="inline-flex items-center gap-1"><x-coin /><x-number :value="$item['coins']" /></span></td></tr>@endif
                @if ($item['days'])<tr><th>{{ __('Tempo VIP') }}</th><td>{{ $item['days'] }} {{ __('dias') }}</td></tr>@endif
                <tr><th>{{ __('Conta') }}</th><td>{{ auth()->user()->name }}</td></tr>
                <tr><th>{{ __('Valor') }}</th><td class="text-sm font-bold">{{ \App\Support\Shop::money($item['price']) }}{{ $item['type'] === 'subscription' ? ' '.__('/ mês') : '' }}</td></tr>
            </tbody>
        </x-table>

        <x-card class="mb-3 text-[11px] space-y-1">
            <p>{{ __('O pagamento é feito na página segura do') }} <strong>Stripe</strong>. {{ __('Os dados do pagamento não passam pelo nosso site.') }}</p>
            @if ($item['coins'])<p>{{ __('Os') }} {{ config('ot.shop.coins_name') }} {{ __('entram na conta assim que o pagamento for confirmado.') }}</p>@endif
            @if ($item['days'])<p>{{ __('O tempo VIP é creditado quando o pagamento for confirmado e nenhum personagem da conta estiver online. Se estiver jogando, ele entra logo depois que você sair do jogo.') }}</p>@endif
            @if ($item['type'] === 'subscription')<p>{{ __('A assinatura é cobrada todo mês até você cancelar na página de Assinaturas. Cancelando, os benefícios continuam até o fim do mês já pago.') }}</p>@endif
        </x-card>

        <form method="POST" action="{{ route('shop.checkout', $item['id']) }}" class="space-y-3">
            @csrf
            <x-checkbox name="terms" required>
                {{ __('Li e aceito o') }} <a href="{{ route('legal.show', 'agreement') }}" class="rt-link" target="_blank">{{ __('Contrato de Serviço') }}</a> e o <a href="{{ route('legal.show', 'extended-agreement') }}" class="rt-link" target="_blank">{{ __('Contrato Estendido') }}</a>.
            </x-checkbox>
            <div class="flex justify-end">
                <x-button variant="success" icon="arrow-right" :disabled="! $configured">{{ __('Ir para o pagamento') }}</x-button>
            </div>
        </form>
    </x-panel>
@endsection
