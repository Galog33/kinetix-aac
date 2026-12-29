@props(['freeze' => null])
{{--
    Aviso de conta em análise na área da conta. Sem congelamento ativo, não mostra nada.

    Props:
    freeze: App\Models\AccountFreeze ativo da conta (ou null)

    <x-account.freeze-notice :freeze="$accountFreeze" />
--}}
@if ($freeze)
    <x-alert type="warning" icon="snowflake" title="{{ __('Sua conta está em análise') }}" {{ $attributes->class('mb-4') }}>
        <p>{{ __('A equipe está analisando a sua conta.') }} {{ $freeze->blocksGame()
            ? __('Até a análise terminar, você não consegue entrar no jogo nem comprar, dar lances, resgatar códigos, trocar o e-mail ou excluir personagens.')
            : __('Você continua jogando normalmente, mas até a análise terminar não consegue comprar, dar lances, resgatar códigos, trocar o e-mail ou excluir personagens.') }}</p>
        @if ($freeze->ticket_id)
            <p class="mt-2">
                <x-button size="sm" icon="message-square" :href="route('account.tickets.show', $freeze->ticket_id)">{{ __('Ver mensagem da equipe') }}</x-button>
            </p>
        @endif
    </x-alert>
@endif
