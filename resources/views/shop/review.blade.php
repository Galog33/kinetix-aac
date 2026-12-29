@extends('layouts.app')

@section('title', 'Review Purchase')

@section('content')
    <x-alert error="shop" class="mb-3" />

    <x-panel title="Review Purchase" icon="coins">
        <x-slot:actions><x-button size="sm" :href="$item['type'] === 'subscription' ? route('shop.subscriptions') : route('shop')">Back</x-button></x-slot:actions>
        <x-shop.not-configured :configured="$configured" />
        <x-steps :steps="['Choose', 'Revisar', 'Payment']" :current="2" label="Buying Steps" class="mb-4" />

        <x-table variant="info" class="mb-3">
            <tbody>
                <tr><th>Produto</th><td class="font-semibold">{{ $item['name'] }}</td></tr>
                @if ($item['coins'])<tr><th>{{ config('ot.shop.coins_name') }}</th><td><span class="inline-flex items-center gap-1"><x-coin /><x-number :value="$item['coins']" /></span></td></tr>@endif
                @if ($item['days'])<tr><th>VIP Time</th><td>{{ $item['days'] }} days</td></tr>@endif
                <tr><th>Account</th><td>{{ auth()->user()->name }}</td></tr>
                <tr><th>Amount</th><td class="text-sm font-bold">{{ \App\Support\Shop::money($item['price']) }}{{ $item['type'] === 'subscription' ? ' / month' : '' }}</td></tr>
            </tbody>
        </x-table>

        <x-card class="mb-3 text-[11px] space-y-1">
            <p>Payment is made on the secure page of <strong>Stripe</strong>. Payment details do not pass through our website.</p>
            @if ($item['coins'])<p>Os {{ config('ot.shop.coins_name') }} They enter the account as soon as the payment is confirmed.</p>@endif
            @if ($item['days'])<p>VIP time is credited when payment is confirmed and no account character is online. If you are playing, it enters right after you quit the game.</p>@endif
            @if ($item['type'] === 'subscription')<p>The subscription is charged every month until you cancel on the Subscriptions page. Canceling, the benefits continue until the end of the month already paid.</p>@endif
        </x-card>

        <form method="POST" action="{{ route('shop.checkout', $item['id']) }}" class="space-y-3">
            @csrf
            <x-checkbox name="terms" required>
                I read and accept the <a href="{{ route('legal.show', 'agreement') }}" class="rt-link" target="_blank">Service Contract</a> e o <a href="{{ route('legal.show', 'extended-agreement') }}" class="rt-link" target="_blank">Contrato Estendido</a>.
            </x-checkbox>
            <div class="flex justify-end">
                <x-button variant="success" icon="arrow-right" :disabled="! $configured">Go to payment</x-button>
            </div>
        </form>
    </x-panel>
@endsection
