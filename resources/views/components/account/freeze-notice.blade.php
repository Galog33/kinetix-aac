@props(['freeze' => null])
{{--
    Aviso de conta em análise na área da conta. Sem congelamento ativo, não mostra nada.

    Props:
    freeze: App\Models\AccountFreeze ativo da conta (ou null)

    <x-account.freeze-notice :freeze="$accountFreeze" />
--}}
@if ($freeze)
    <x-alert type="warning" icon="snowflake" title="Your account is under review" {{ $attributes->class('mb-4') }}>
        <p>The staff is analyzing your account. {{ $freeze->blocksGame()
            ? 'Until the analysis is over, you cannot enter the game or buy, bid, redeem codes, exchange email or delete characters.'
            : 'You continue playing normally, but until the analysis is over you can\'t buy, bid, redeem codes, exchange email or delete characters.' }}</p>
        @if ($freeze->ticket_id)
            <p class="mt-2">
                <x-button size="sm" icon="message-square" :href="route('account.tickets.show', $freeze->ticket_id)">View staff message</x-button>
            </p>
        @endif
    </x-alert>
@endif
