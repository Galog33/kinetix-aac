@extends('layouts.app')

@section('title', 'Confirm Bid')

@php
    $a = $auction;
    $world = $gameWorld->name;
@endphp

@section('content')
    <x-panel title="Confirm Bid" icon="coins">
        <div class="mx-auto max-w-2xl py-2">
            <x-back-link :href="route('bazaar.show', $a->id)" class="mb-4">Auction Details</x-back-link>

            <div class="mb-5 flex items-center gap-3">
                <span class="grid size-12 shrink-0 place-items-center rounded-lg border border-line bg-surface text-link"><x-icon name="shield-check" class="w-6 h-6" /></span>
                <div>
                    <h1 class="text-2xl font-bold leading-tight text-link">Go over your thing.</h1>
                    <p class="text-xs text-muted">Check out the character and his maximum bid before confirming.</p>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-line">
                <div class="bg-surface px-4 py-6 text-center">
                    <p class="text-[10px] uppercase tracking-[.15em] text-muted">Maximum pitch</p>
                    <p class="my-1 inline-flex items-center gap-2 text-4xl font-bold text-link"><x-number :value="$amount" /><x-coin :size="24" /></p>
                    <p class="text-[10px] uppercase tracking-[.15em] text-muted">Transferable Coins</p>
                </div>
                <div class="border-t border-line px-4 py-4 text-xs">
                    <p class="text-[10px] uppercase tracking-[.12em] text-muted">Character</p>
                    <x-character.link :name="$a->name" class="text-sm font-semibold" />
                    <dl class="mt-4 grid grid-cols-3 gap-3">
                        @foreach (['Level' => $a->level, 'Vocation' => $a->vocation_name, 'Mundo' => $world] as $label => $value)
                            <div>
                                <dt class="text-[10px] uppercase tracking-[.12em] text-muted">{{ $label }}</dt>
                                <dd class="text-sm font-semibold">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>

            <x-alert type="warning" class="mt-4 text-[11px]">
                A reserva de <strong><x-number :value="$reserve" /> coins</strong> 10 % of maximum bid, minimum bid {{ config('ot.bazaar.reserve_minimum') }}) will be deducted from your balance as a deposit. If another player makes a bigger bid, the deposit will be returned to your account. If you win, you pay only what is necessary to stay ahead, up to that limit.
                <strong>Bids can't be canceled.</strong>
            </x-alert>

            <form method="POST" action="{{ route('bazaar.bid.store', $a->id) }}" class="mt-4 flex gap-2">
                @csrf
                <input type="hidden" name="amount" value="{{ $amount }}">
                <x-button size="sm" icon="gavel">Confirm and send bid</x-button>
                <x-button size="sm" variant="secondary" :href="route('bazaar.show', $a->id)">Back</x-button>
            </form>
        </div>
    </x-panel>
@endsection
