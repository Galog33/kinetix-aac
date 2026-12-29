@extends('layouts.app')

@section('title', 'Usar Game Code')

@section('content')
    <x-panel title="Usar Game Code" icon="gift">
        <x-status />
        <x-back-link :href="route('account')" class="mb-3">Back to Account</x-back-link>
        <x-alert type="info" class="mb-3">Rescue a game code for VIP days or {{ config('ot.shop.coins_name') }}. O prêmio vai para esta conta e o código não pode ser usado de novo.</x-alert>

        <form method="POST" action="{{ route('account.game-code') }}" data-require-filled>
            @csrf
            <x-table variant="info">
                <tbody>
                    <tr>
                        <th><label for="code" class="inline-flex items-center gap-1"><x-icon name="gift" class="w-3 h-3" />Digite o Game Code</label></th>
                        <td>
                            <x-field name="code" required maxlength="40" autocomplete="off" autofocus class="max-w-xs font-mono uppercase tracking-[.2em]" placeholder="SAY YOUR CODE HERE" />
                        </td>
                    </tr>
                </tbody>
            </x-table>
            <p class="mt-2 text-[10px] text-muted">VIP days are only credited with all the characters in the account out of the game. If you are online, credit happens on your own right after you leave.</p>
            <div class="mt-3 flex gap-2 border-t border-line pt-3">
                <x-button size="sm" variant="secondary" :href="route('account')">Cancel</x-button>
                <x-button size="sm" icon="gift" disabled>Rescue Code</x-button>
            </div>
        </form>
    </x-panel>

    @if ($history->isNotEmpty())
        <x-panel title="Rescued Codes" icon="hourglass">
            <x-table scroll class="min-w-max">
                    <thead><tr><th>Code</th><th>Prize</th><th>Date</th></tr></thead>
                    <tbody>
                        @foreach ($history as $h)
                            <tr>
                                <td class="font-mono"><x-copy :value="$h->code" label="Copy Code" /></td>
                                <td>{{ (new \App\Models\GameCode(['coins' => $h->coins, 'vip_days' => $h->vip_days]))->describe() }}</td>
                                <td><x-date :value="$h->created_at" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        </x-panel>
    @endif
@endsection
