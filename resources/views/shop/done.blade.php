@extends('layouts.app')

@section('title', 'Pedido #'.$order->id)

@section('content')
    <x-panel :title="'Pedido #'.$order->id" icon="coins">
        <x-slot:actions><x-button size="sm" :href="route('shop')">Back to the Store</x-button></x-slot:actions>
        <x-steps :steps="['Choose', 'Revisar', 'Payment']" :current="3" label="Buying Steps" class="mb-4" />

        <x-card class="text-center">
            @if ($order->status === 'paid' && $order->product_type === 'recovery_key')
                <p class="text-sm font-bold text-success">Payment confirmed!</p>
                <p class="mt-1 text-xs">Your Recovery Key is ready. It appears only once: write it down now.</p>
                <x-button size="sm" icon="key-round" :href="route('account.recovery-key')" class="mt-2">View my Recovery Key</x-button>
            @elseif ($order->status === 'paid' && ! $order->awaitingCredit())
                <p class="text-sm font-bold text-success">Payment confirmed!</p>
                <p class="mt-1 text-xs">{{ $order->product_name }} It's already been credited to your account.</p>
            @elseif ($order->status === 'paid')
                <p class="text-sm font-bold text-success">Payment confirmed!</p>
                <p class="mt-1 text-xs">VIP time comes in as soon as no account characters are online. Quit the game and it will be credited in up to a minute.</p>
            @elseif ($cancelled)
                <p class="text-sm font-bold">Payment not completed</p>
                <p class="mt-1 text-xs">You left the pay page, nothing was charged.</p>
                <x-button size="sm" :href="route('shop.review', $order->product_id)" class="mt-2">Try again</x-button>
            @elseif ($order->status === 'pending')
                <p class="text-sm font-bold">Waiting for confirmation of payment</p>
                <p class="mt-1 text-xs">Once Stripe confirms, the product is credited automatically. Payments by PIX or newsletter can take a little more. Update this page in moments.</p>
            @else
                <p class="text-sm font-bold text-danger">{{ \App\Models\ShopOrder::STATUSES[$order->status] ?? $order->status }}</p>
                <p class="mt-1 text-xs">Payment hasn't been completed.</p>
            @endif
        </x-card>

        <x-table variant="info" class="mt-3">
            <tbody>
                <tr><th>Produto</th><td>{{ $order->product_name }}</td></tr>
                <tr><th>Amount</th><td>{{ \App\Support\Shop::money($order->amount, $order->currency) }}</td></tr>
                <tr><th>Created in</th><td><x-date :value="$order->created_at" /></td></tr>
                @if ($order->paid_at)<tr><th>Pago em</th><td><x-date :value="$order->paid_at" /></td></tr>@endif
            </tbody>
        </x-table>
        <p class="mt-2 text-[10px] text-muted">Is there a problem with the purchase? <a href="{{ route('account.tickets.create', ['category' => 'payment']) }}" class="rt-link">Abra um ticket</a> informing the request number.</p>
    </x-panel>
@endsection
