@extends('layouts.app')

@section('title', 'Recovery Key')

@section('content')
    <x-panel title="Recovery Key" icon="key-round">
        <x-status />
        <a href="{{ route('account.manage') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Back to Account</a>

        @if ($key)
            <x-alert type="warning" icon="key-round" title="Write down your Recovery Key now" class="mb-3 text-xs"><p>It only appears this time. Keep it on paper or in a safe place outside the game computer. The staff cannot show it again.</p></x-alert>
            <p class="rk-key" data-copy>{{ $key }}</p>
            <form method="POST" action="{{ route('account.recovery-key.confirm') }}" class="mt-3 flex justify-center" data-confirm="Did you write down Recovery Key? It will not be shown again.">
                @csrf
                <x-button icon="shield-check">I've already written down my key</x-button>
            </form>
        @else
            <p class="mb-3 text-xs">A Recovery Key lets you reset your account password through the Lost Account page, even without email access. Each key can be used once; buying a new one replaces the previous key.</p>

            <x-table variant="info" class="mb-3">
                <tbody>
                    <tr><th>Situation</th>
                        <td>
                            @if ($row && ! $row->used_at)<span class="font-semibold text-success">Active</span> <span class="text-muted">(since <x-date :value="$row->created_at" format="date" />)</span>
                            @elseif ($row)<span class="text-muted">Usada em <x-date :value="$row->used_at" format="date" /></span>
                            @else <span class="text-muted">None</span>
                            @endif
                        </td>
                    </tr>
                    @if ($product)<tr><th>Price</th><td>{{ \App\Support\Shop::money($product['price']) }}</td></tr>@endif
                </tbody>
            </x-table>

            @if ($pending)
                <p class="mb-3 text-center text-[11px] text-muted">There is a purchase awaiting confirmation of payment (<a href="{{ route('shop.done', $pending) }}" class="rt-link">pedido #{{ $pending->id }}</a>). The key appears here as soon as the payment is confirmed.</p>
            @endif

            <div class="flex justify-center gap-2">
                @if ($product)
                    <x-button icon="key-round" :href="route('shop.review', $product['id'])">{{ $row && ! $row->used_at ? 'Buy New Recovery Key' : 'Buy Recovery Key' }}</x-button>
                @else
                    <p class="text-xs text-muted">The sale of Recovery Keys is not available.</p>
                @endif
            </div>
        @endif
    </x-panel>
@endsection
