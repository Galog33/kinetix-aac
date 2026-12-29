@extends('layouts.app')

@section('title', __('Usar Game Code'))

@section('content')
    <x-panel :title="__('Usar Game Code')" icon="gift">
        <x-status />
        <x-back-link :href="route('account')" class="mb-3">{{ __('Voltar para Conta') }}</x-back-link>
        <x-alert type="info" class="mb-3">{{ __('Resgate um código de jogo por dias VIP ou') }} {{ config('ot.shop.coins_name') }}. {{ __('O prêmio vai para esta conta e o código não pode ser usado de novo.') }}</x-alert>

        <form method="POST" action="{{ route('account.game-code') }}" data-require-filled>
            @csrf
            <x-table variant="info">
                <tbody>
                    <tr>
                        <th><label for="code" class="inline-flex items-center gap-1"><x-icon name="gift" class="w-3 h-3" />{{ __('Digite o Game Code') }}</label></th>
                        <td>
                            <x-field name="code" required maxlength="40" autocomplete="off" autofocus class="max-w-xs font-mono uppercase tracking-[.2em]" placeholder="{{ __('DIGITE SEU CÓDIGO AQUI') }}" />
                        </td>
                    </tr>
                </tbody>
            </x-table>
            <p class="mt-2 text-[10px] text-muted">{{ __('Dias de VIP só são creditados com todos os personagens da conta fora do jogo. Se você estiver online, o crédito acontece sozinho logo depois que sair.') }}</p>
            <div class="mt-3 flex gap-2 border-t border-line pt-3">
                <x-button size="sm" variant="secondary" :href="route('account')">{{ __('Cancelar') }}</x-button>
                <x-button size="sm" icon="gift" disabled>{{ __('Resgatar Código') }}</x-button>
            </div>
        </form>
    </x-panel>

    @if ($history->isNotEmpty())
        <x-panel title="{{ __('Códigos Resgatados') }}" icon="hourglass">
            <x-table scroll class="min-w-max">
                    <thead><tr><th>{{ __('Código') }}</th><th>{{ __('Prêmio') }}</th><th>{{ __('Data') }}</th></tr></thead>
                    <tbody>
                        @foreach ($history as $h)
                            <tr>
                                <td class="font-mono"><x-copy :value="$h->code" label="{{ __('Copiar código') }}" /></td>
                                <td>{{ (new \App\Models\GameCode(['coins' => $h->coins, 'vip_days' => $h->vip_days]))->describe() }}</td>
                                <td><x-date :value="$h->created_at" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        </x-panel>
    @endif
@endsection
