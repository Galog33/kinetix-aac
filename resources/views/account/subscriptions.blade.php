@extends('layouts.app')

@section('title', 'My Signatures')

@php
    $plan = $subscription ? \App\Support\Shop::subscription($subscription->product_id) : null;
    $fmt = fn ($d) => $d->setTimezone(config('app.timezone'))->locale('en')->translatedFormat('M j, Y');
@endphp

@section('content')
    <x-panel title="My Signatures" icon="refresh">
        <x-status />
        <x-alert error="shop" class="mb-3" />
        <a href="{{ route('account.manage') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Back to Account</a>

        <x-card class="mb-4 flex items-center gap-3">
            <x-icon name="crown" class="w-7 h-7 shrink-0 text-coin" />
            <div>
                <p class="text-sm font-semibold">Time remaining from account</p>
                <p class="text-[11px] text-muted">
                    @if ($freePremium) VIP is available to everyone on the server
                    @elseif ($vipEndsAt) {{ (int) ceil(now()->diffInDays($vipEndsAt)) }} VIP days (until {{ $fmt($vipEndsAt) }})
                    @else Sem tempo VIP ativo
                    @endif
                </p>
            </div>
        </x-card>

        @if ($subscription)
            <x-card>
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-bold">{{ $plan['name'] ?? $subscription->product_id }}</p>
                        <p class="text-[11px] text-muted">{{ $plan ? $plan['days'].' VIP days per month'.($plan['coins'] ? ' + '.App\Support\DisplayNumber::format($plan['coins']).' '.config('ot.shop.coins_name') : '') : '' }}</p>
                    </div>
                    @if ($plan)<span class="sh-price sh-price-inline">{{ \App\Support\Shop::money($plan['price']) }} / month</span>@endif
                </div>
                <x-table variant="info" class="mt-3">
                    <tbody>
                        <tr><th>Situation</th><td class="font-semibold {{ $subscription->status === 'past_due' ? 'text-danger' : 'text-success' }}">{{ $subscription->status === 'past_due' ? 'Payment pending' : 'Active' }}</td></tr>
                        @if ($subscription->current_period_end)
                            <tr><th>{{ $subscription->cancel_at_period_end ? 'Termina em' : 'Next recovery' }}</th><td>{{ $fmt($subscription->current_period_end) }}</td></tr>
                        @endif
                        <tr><th>Automatic renewal</th><td>{{ $subscription->cancel_at_period_end ? 'Cancelled' : 'Ligada' }}</td></tr>
                    </tbody>
                </x-table>
                @unless ($subscription->cancel_at_period_end)
                    <form method="POST" action="{{ route('shop.subscriptions.cancel') }}" class="mt-3 flex justify-center" data-confirm="Cancel subscription renewal? VIP continues until the end of the paid period.">
                        @csrf
                        <x-button variant="danger" size="sm">Cancel renewal</x-button>
                    </form>
                @endunless
            </x-card>
        @else
            <x-empty icon="refresh">
                You have no active signature.
                <x-slot:action><x-button size="sm" :href="route('shop.subscriptions')">Ver planos</x-button></x-slot:action>
            </x-empty>
        @endif
    </x-panel>
@endsection
