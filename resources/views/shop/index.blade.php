@extends('layouts.app')

@section('title', 'Store')

@php
    $coinsName = config('ot.shop.coins_name');
@endphp

@section('content')
    <x-panel title="Store" icon="coins">
        <x-status />
        <x-alert error="shop" class="mb-3" />
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="refresh" :href="route('shop.subscriptions')">Subscriptions</x-button>
        </x-slot:actions>
        <x-shop.not-configured :configured="$configured" />
        <x-steps :steps="['Choose', 'Revisar', 'Payment']" :current="1" label="Buying Steps" class="mb-4" />

        <div class="mb-3 grid grid-cols-2 gap-2">
            <x-stat label="Your balance" class="text-center"><span class="inline-flex items-center gap-1"><x-coin /><x-number :value="$balance['coins']" /> {{ $coinsName }}</span></x-stat>
            <x-stat label="VIP left" class="text-center">{{ $balance['vip_days'] }} {{ $balance['vip_days'] === 1 ? 'day' : 'days' }}</x-stat>
        </div>

        <h3 class="mb-2 text-xs font-bold">{{ $coinsName }}</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            @foreach (config('ot.shop.packages') as $p)
                <a href="{{ route('shop.review', $p['id']) }}" class="sh-card">
                    <x-coin :size="24" class="mx-auto block" />
                    <span class="mt-1 block text-sm font-bold"><x-number :value="$p['coins']" /></span>
                    <span class="block text-[10px] text-muted">{{ $coinsName }}</span>
                    @if (! empty($p['bonus']))<x-badge variant="success" class="absolute top-1.5 right-1.5">+<x-number :value="$p['bonus']" /> bonus</x-badge>@endif
                    <span class="sh-price">{{ \App\Support\Shop::money($p['price']) }}</span>
                </a>
            @endforeach
        </div>

        <h3 class="mt-4 mb-2 text-xs font-bold">VIP Time</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            @foreach (config('ot.shop.vip') as $p)
                <a href="{{ route('shop.review', $p['id']) }}" class="sh-card">
                    <x-icon name="crown" class="w-7 h-7 mx-auto text-coin" />
                    <span class="mt-1 block text-sm font-bold">{{ $p['days'] }} days</span>
                    <span class="block text-[10px] text-muted">de VIP</span>
                    <span class="sh-price">{{ \App\Support\Shop::money($p['price']) }}</span>
                </a>
            @endforeach
        </div>
        <p class="mt-2 text-[10px] text-muted">See what VIP offers on the page <a href="{{ route('vip') }}" class="rt-link">VIP</a>. Prefer to renew every month? See the <a href="{{ route('shop.subscriptions') }}" class="rt-link">subscriptions</a>.</p>
    </x-panel>

    @if ($orders->isNotEmpty())
        <x-panel title="Your Shopping" icon="ticket" id="historico">
            <x-table scroll class="min-w-max">
                    <thead><tr><th>#</th><th>Produto</th><th>Amount</th><th>Date</th><th class="text-right">Situation</th></tr></thead>
                    <tbody>
                        @foreach ($orders as $o)
                            <tr>
                                <td>{{ $o->id }}</td>
                                <td><a href="{{ route('shop.done', $o) }}" class="rt-link">{{ $o->product_name }}</a></td>
                                <td>{{ \App\Support\Shop::money($o->amount, $o->currency) }}</td>
                                <td class="whitespace-nowrap"><x-date :value="$o->created_at" /></td>
                                <td class="text-right">{{ $o->awaitingCredit() ? 'Paid (waiting credit)' : (\App\Models\ShopOrder::STATUSES[$o->status] ?? $o->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        </x-panel>
    @endif
@endsection
