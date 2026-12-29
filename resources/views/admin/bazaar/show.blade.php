@extends('layouts.admin')

@section('title', __('Leilão #').$auction->id)


@section('header')
    <x-admin.page-header :title="$auction->name" :crumbs="[__('Mercado') => null, 'Char Bazaar' => route('admin.bazaar')]">
        <x-slot:badges><x-bazaar.status :status="$auction->status" /></x-slot:badges>
        <x-slot:actions>
            <x-button variant="secondary" size="sm" :href="route('bazaar.show', $auction->id)" icon="external-link" target="_blank">{{ __('Ver no site') }}</x-button>
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="hash">{{ __('Leilão') }} {{ $auction->id }}</x-admin.meta>
            <x-admin.meta icon="user"><x-character.summary :vocation="$vocation" :level="$auction->level" /></x-admin.meta>
            <x-admin.meta><x-coin :size="14" />{{ __('Lance atual:') }} <strong><x-number :value="$auction->bid_value" /></strong></x-admin.meta>
            <x-admin.meta icon="gavel"><strong>{{ $bids->count() }}</strong> {{ __('contas deram lance') }}</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    @if ($pairCount >= 2)
        <x-alert type="warning" icon="repeat-2" :title="__(':seller_name já vendeu :paircount personagens para :bidder_name', ['seller_name' => $auction->seller_name, 'paircount' => $pairCount, 'bidder_name' => $auction->bidder_name])">
            {{ __('Pode ser normal (amigos, guild), mas também é o jeito mais comum de passar coins entre contas. Confira o histórico das duas contas.') }}
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <x-admin.card title="{{ __('Leilão') }}" icon="store" flush>
            <x-table variant="info">
                <tbody>
                    <tr>
                        <th>{{ __('Vendedor') }}</th>
                        <td>@if ($auction->seller_name)<a href="{{ route('admin.players.show', ['account' => $auction->seller_account_id, 'tab' => 'bazaar']) }}" class="rt-link">{{ $auction->seller_name }}</a>@else — @endif</td>
                    </tr>
                    <tr>
                        <th>{{ __('Maior lance') }}</th>
                        <td>@if ($auction->bidder_name)<a href="{{ route('admin.players.show', ['account' => $auction->bidder_account_id, 'tab' => 'bazaar']) }}" class="rt-link">{{ $auction->bidder_name }}</a>@else {{ __('Ninguém') }} @endif</td>
                    </tr>
                    <tr><th>{{ __('Lance inicial') }}</th><td><x-number :value="$auction->start_bid" /></td></tr>
                    <tr><th>{{ __('Lance atual') }}</th><td><x-number :value="$auction->current_bid" /></td></tr>
                    <tr><th>{{ __('Taxa de anúncio') }}</th><td><x-number :value="$auction->fee" /></td></tr>
                    <tr><th>{{ __('Comissão') }}</th><td>{{ $auction->commission_percent }}% @if ($auction->current_bid)<span class="text-muted">(<x-number :value="$commission" /> coins)</span>@endif</td></tr>
                    @if ($auction->current_bid)
                        <tr><th>{{ __('Vendedor recebe') }}</th><td class="font-semibold"><x-number :value="$auction->current_bid - $commission" /> coins {{ (int) $auction->status === 3 ? '' : __('se terminar assim') }}</td></tr>
                    @endif
                </tbody>
            </x-table>
        </x-admin.card>

        <x-admin.card :title="__('Datas')" icon="calendar" flush>
            <x-table variant="info">
                <tbody>
                    @foreach ($dates as $label => $date)
                        <tr><th>{{ $label }}</th><td><x-date :value="$date" empty="—" /></td></tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    </div>

    @if ($sellerOther->isNotEmpty())
        <x-admin.card title="{{ __('Outros leilões do vendedor') }}" icon="history" flush>
            <x-table scroll class="min-w-max">
                <tbody>
                    @foreach ($sellerOther as $other)
                        <tr data-href="{{ route('admin.bazaar.show', $other->id) }}" class="cursor-pointer">
                            <td><a href="{{ route('admin.bazaar.show', $other->id) }}" class="rt-link font-semibold">{{ $other->name }}</a> <x-character.summary :level="$other->level" class="text-[10px] text-muted" /></td>
                            <td class="whitespace-nowrap text-muted"><x-date :value="$other->end_at" format="date" /></td>
                            <td class="whitespace-nowrap text-right"><x-coin :size="14" /><x-number :value="$other->bid_value" /></td>
                            <td><x-bazaar.status :status="$other->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    @endif

    <x-admin.card :title="__('Lances')" icon="gavel" flush>
        @if ($bids->isEmpty())
            <x-admin.empty icon="gavel">{{ __('Ninguém deu lance.') }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead><tr><th>{{ __('Conta') }}</th><th class="text-right">{{ __('Lance máximo') }}</th><th class="text-right">{{ __('Coins reservadas') }}</th><th>{{ __('Data') }}</th></tr></thead>
                <tbody>
                    @foreach ($bids as $bid)
                        <tr>
                            <td>
                                <a href="{{ route('admin.players.show', ['account' => $bid->account_id, 'tab' => 'bazaar']) }}" class="rt-link">{{ $bid->account_name ?? '#'.$bid->account_id }}</a>
                                @if ($bid->account_id == $auction->bidder_account_id)<x-badge variant="success" soft class="ml-1">{{ __('Maior lance') }}</x-badge>@endif
                            </td>
                            <td class="whitespace-nowrap text-right"><x-number :value="$bid->bid_limit" /></td>
                            <td class="whitespace-nowrap text-right"><x-number :value="$bid->reserved" /></td>
                            <td class="whitespace-nowrap"><x-date :value="$bid->created_at" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>
@endsection
