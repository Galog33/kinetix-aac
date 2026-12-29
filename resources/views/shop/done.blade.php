@extends('layouts.app')

@section('title', __('Pedido #').$order->id)

@section('content')
    <x-panel :title="__('Pedido #:id', ['id' => $order->id])" icon="coins">
        <x-slot:actions><x-button size="sm" :href="route('shop')">{{ __('Voltar para a Loja') }}</x-button></x-slot:actions>
        <x-steps :steps="[__('Escolher'), __('Revisar'), __('Pagamento')]" :current="3" label="{{ __('Etapas da compra') }}" class="mb-4" />

        <x-card class="text-center">
            @if ($order->status === 'paid' && $order->product_type === 'recovery_key')
                <p class="text-sm font-bold text-success">{{ __('Pagamento confirmado!') }}</p>
                <p class="mt-1 text-xs">{{ __('A sua Recovery Key está pronta. Ela aparece uma única vez: anote agora.') }}</p>
                <x-button size="sm" icon="key-round" :href="route('account.recovery-key')" class="mt-2">{{ __('Ver minha Recovery Key') }}</x-button>
            @elseif ($order->status === 'paid' && ! $order->awaitingCredit())
                <p class="text-sm font-bold text-success">{{ __('Pagamento confirmado!') }}</p>
                <p class="mt-1 text-xs">{{ $order->product_name }} {{ __('já foi creditado na sua conta. Obrigado pelo apoio!') }}</p>
            @elseif ($order->status === 'paid')
                <p class="text-sm font-bold text-success">{{ __('Pagamento confirmado!') }}</p>
                <p class="mt-1 text-xs">{{ __('O tempo VIP entra assim que nenhum personagem da conta estiver online. Saia do jogo e ele será creditado em até um minuto.') }}</p>
            @elseif ($cancelled)
                <p class="text-sm font-bold">{{ __('Pagamento não concluído') }}</p>
                <p class="mt-1 text-xs">{{ __('Você saiu da página de pagamento. Nada foi cobrado.') }}</p>
                <x-button size="sm" :href="route('shop.review', $order->product_id)" class="mt-2">{{ __('Tentar de novo') }}</x-button>
            @elseif ($order->status === 'pending')
                <p class="text-sm font-bold">{{ __('Aguardando confirmação do pagamento') }}</p>
                <p class="mt-1 text-xs">{{ __('Assim que o Stripe confirmar, o produto é creditado automaticamente. Pagamentos por PIX ou boleto podem levar um pouco mais. Atualize esta página em instantes.') }}</p>
            @else
                <p class="text-sm font-bold text-danger">{{ \App\Models\ShopOrder::STATUSES[$order->status] ?? $order->status }}</p>
                <p class="mt-1 text-xs">{{ __('O pagamento não foi concluído. Nada foi creditado.') }}</p>
            @endif
        </x-card>

        <x-table variant="info" class="mt-3">
            <tbody>
                <tr><th>{{ __('Produto') }}</th><td>{{ $order->product_name }}</td></tr>
                <tr><th>{{ __('Valor') }}</th><td>{{ \App\Support\Shop::money($order->amount, $order->currency) }}</td></tr>
                <tr><th>{{ __('Criado em') }}</th><td><x-date :value="$order->created_at" /></td></tr>
                @if ($order->paid_at)<tr><th>{{ __('Pago em') }}</th><td><x-date :value="$order->paid_at" /></td></tr>@endif
            </tbody>
        </x-table>
        <p class="mt-2 text-[10px] text-muted">{{ __('Algum problema com a compra?') }} <a href="{{ route('account.tickets.create', ['category' => 'payment']) }}" class="rt-link">{{ __('Abra um ticket') }}</a> {{ __('informando o número do pedido.') }}</p>
    </x-panel>
@endsection
