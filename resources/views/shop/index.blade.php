@extends('layouts.app')

@section('title', __('Loja'))

@php
    $coinsName = config('ot.shop.coins_name');
@endphp

@section('content')
    <x-panel title="{{ __('Loja') }}" icon="coins">
        <x-status />
        <x-alert error="shop" class="mb-3" />
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="refresh" :href="route('shop.subscriptions')">{{ __('Assinaturas') }}</x-button>
        </x-slot:actions>
        <x-shop.not-configured :configured="$configured" />
        <x-steps :steps="[__('Escolher'), __('Revisar'), __('Pagamento')]" :current="1" label="{{ __('Etapas da compra') }}" class="mb-4" />

        <div class="mb-3 grid grid-cols-2 gap-2">
            <x-stat label="{{ __('Seu saldo') }}" class="text-center"><span class="inline-flex items-center gap-1"><x-coin /><x-number :value="$balance['coins']" /> {{ $coinsName }}</span></x-stat>
            <x-stat label="{{ __('VIP restante') }}" class="text-center">{{ $balance['vip_days'] }} {{ $balance['vip_days'] === 1 ? __('dia') : __('dias') }}</x-stat>
        </div>

        <h3 class="mb-2 text-xs font-bold">{{ $coinsName }}</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            @foreach (config('ot.shop.packages') as $p)
                <a href="{{ route('shop.review', $p['id']) }}" class="sh-card">
                    <x-coin :size="24" class="mx-auto block" />
                    <span class="mt-1 block text-sm font-bold"><x-number :value="$p['coins']" /></span>
                    <span class="block text-[10px] text-muted">{{ $coinsName }}</span>
                    @if (! empty($p['bonus']))<x-badge variant="success" class="absolute top-1.5 right-1.5">+<x-number :value="$p['bonus']" /> {{ __('bônus') }}</x-badge>@endif
                    <span class="sh-price">{{ \App\Support\Shop::money($p['price']) }}</span>
                </a>
            @endforeach
        </div>

        <h3 class="mt-4 mb-2 text-xs font-bold">{{ __('Tempo VIP') }}</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            @foreach (config('ot.shop.vip') as $p)
                <a href="{{ route('shop.review', $p['id']) }}" class="sh-card">
                    <x-icon name="crown" class="w-7 h-7 mx-auto text-coin" />
                    <span class="mt-1 block text-sm font-bold">{{ $p['days'] }} {{ __(__('dias')) }}</span>
                    <span class="block text-[10px] text-muted">{{ __('de VIP') }}</span>
                    <span class="sh-price">{{ \App\Support\Shop::money($p['price']) }}</span>
                </a>
            @endforeach
        </div>
        <p class="mt-2 text-[10px] text-muted">{{ __('Veja o que o VIP oferece na página') }} <a href="{{ route('vip') }}" class="rt-link">VIP</a>. {{ __('Prefere renovar todo mês? Veja as') }} <a href="{{ route('shop.subscriptions') }}" class="rt-link">{{ __('assinaturas') }}</a>.</p>
    </x-panel>

    @if ($orders->isNotEmpty())
        <x-panel title="{{ __('Suas Compras') }}" icon="ticket" id="historico">
            <x-table scroll class="min-w-max">
                    <thead><tr><th>#</th><th>{{ __('Produto') }}</th><th>{{ __('Valor') }}</th><th>{{ __('Data') }}</th><th class="text-right">{{ __('Situação') }}</th></tr></thead>
                    <tbody>
                        @foreach ($orders as $o)
                            <tr>
                                <td>{{ $o->id }}</td>
                                <td><a href="{{ route('shop.done', $o) }}" class="rt-link">{{ $o->product_name }}</a></td>
                                <td>{{ \App\Support\Shop::money($o->amount, $o->currency) }}</td>
                                <td class="whitespace-nowrap"><x-date :value="$o->created_at" /></td>
                                <td class="text-right">{{ $o->awaitingCredit() ? __('Pago (aguardando crédito)') : (\App\Models\ShopOrder::STATUSES[$o->status] ?? $o->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        </x-panel>
    @endif
@endsection
