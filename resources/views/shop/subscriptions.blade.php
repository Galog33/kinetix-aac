@extends('layouts.app')

@section('title', 'Subscriptions')

@php
    $active = $current?->isActive();
    $plan = $current ? \App\Support\Shop::subscription($current->product_id) : null;
@endphp

@section('content')
    <x-panel title="Subscriptions" icon="refresh">
        <x-status />
        <x-alert error="shop" class="mb-3" />
        <x-slot:actions><x-button size="sm" :href="route('shop')">Back to the Store</x-button></x-slot:actions>
        <x-shop.not-configured :configured="$configured" />
        <p class="mb-3 text-xs">With a subscription, the VIP is renovated alone every month. You can cancel whenever you want and the benefits continue until the end of the month already paid.</p>

        @if ($active)
            <x-card class="mb-3">
                <p class="text-xs font-bold">Your subscription: {{ $plan['name'] ?? $current->product_id }}</p>
                <p class="mt-1 text-[11px]">
                    Situation: <strong>{{ $current->status === 'past_due' ? 'Payment pending' : 'Active' }}</strong>
                    @if ($current->current_period_end) · {{ $current->cancel_at_period_end ? 'Termina em' : 'Next recovery in' }} <x-date :value="$current->current_period_end" format="date" />@endif
                </p>
                @if ($current->cancel_at_period_end)
                    <p class="mt-1 text-[11px] text-muted">Renewal cancelled.</p>
                @else
                    <form method="POST" action="{{ route('shop.subscriptions.cancel') }}" class="mt-2" data-confirm="Cancel subscription renewal?">
                        @csrf
                        <x-button variant="danger" size="sm">Cancel renewal</x-button>
                    </form>
                @endif
            </x-card>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            @foreach (config('ot.shop.subscriptions') as $p)
                <div class="sh-card sh-card-static">
                    <x-icon name="crown" class="w-7 h-7 mx-auto text-coin" />
                    <span class="mt-1 block text-sm font-bold">{{ $p['name'] }}</span>
                    <span class="block text-[10px] text-muted">{{ $p['days'] }} VIP days per month{{ ! empty($p['coins']) ? ' + '.App\Support\DisplayNumber::format($p['coins']).' '.config('ot.shop.coins_name') : '' }}</span>
                    <span class="sh-price">{{ \App\Support\Shop::money($p['price']) }} / month</span>
                    @if ($active)
                        <span class="mt-2 block text-[10px] text-muted">You already have an active signature.</span>
                    @else
                        <x-button variant="success" size="sm" :href="route('shop.review', $p['id'])" class="mt-2">Assinar</x-button>
                    @endif
                </div>
            @endforeach
        </div>
    </x-panel>
@endsection
