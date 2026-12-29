@extends('layouts.app')

@section('title', __('Excluir Conta'))

@section('content')
    <x-panel title="{{ __('Exclusão de Conta') }}" icon="file-warning">
        <x-status />
        <x-slot:actions><a href="{{ route('account.manage') }}" class="lg-back"><x-icon name="arrow-right" class="w-3 h-3 rotate-180" />{{ __('Voltar') }}</a></x-slot:actions>

        @if ($scheduled)
            <x-alert type="warning" icon="hourglass" title="{{ __('Exclusão agendada') }}" class="text-xs"><p>{{ __('A sua conta será excluída em') }} <strong><x-date :value="$scheduled->delete_at" /></strong>. {{ __('Até lá você continua jogando normalmente e pode cancelar a qualquer momento.') }}</p></x-alert>
            <form method="POST" action="{{ route('account.terminate.cancel') }}" class="mt-3 flex justify-center">
                @csrf
                <x-button icon="refresh">{{ __('Cancelar exclusão') }}</x-button>
            </form>
        @else
            <x-alert type="warning" icon="file-warning" title="{{ __('Atenção: esta ação é permanente') }}" class="mb-3 text-xs"><p>{{ __('Depois de') }} {{ $days }} {{ $days === 1 ? __('dia') : __('dias') }}{{ __(', a conta e todos os personagens dela são excluídos e não podem ser recuperados. Coins, tempo VIP e itens também são perdidos, sem reembolso. Durante a espera você pode cancelar.') }}</p></x-alert>

            <p class="mb-1 text-xs font-semibold">{{ __('Personagens que serão excluídos (') }}{{ $characters->count() }})</p>
            @if ($characters->isEmpty())
                <p class="mb-3 text-xs text-muted">{{ __('Nenhum personagem.') }}</p>
            @else
                <ul class="mb-3 flex flex-wrap gap-1.5 text-[11px]">
                    @foreach ($characters as $c)<li class="tm-chip">{{ $c->name }} <span class="text-muted">({{ $c->level }})</span></li>@endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('account.terminate') }}">
                @csrf
                <x-table variant="info">
                    <tbody>
                        <tr>
                            <th><label for="password" class="inline-flex items-center gap-1"><x-icon name="lock" class="w-3 h-3" />{{ __('Senha:') }}</label></th>
                            <td>
                                <x-field name="password" type="password" autocomplete="current-password" required class="py-1 max-w-xs" placeholder="{{ __('Digite a senha da sua conta') }}" />
                            </td>
                        </tr>
                        <tr>
                            <th>{{ __('Confirmação:') }}</th>
                            <td>
                                <x-checkbox name="confirm" required>{{ __('Entendo que a conta e todos os personagens serão excluídos permanentemente.') }}</x-checkbox>
                            </td>
                        </tr>
                    </tbody>
                </x-table>
                <div class="mt-3 flex justify-center gap-2">
                    <x-button variant="danger" icon="file-warning">{{ __('Solicitar Exclusão') }}</x-button>
                    <x-button variant="secondary" :href="route('account.manage')">{{ __('Voltar') }}</x-button>
                </div>
            </form>
        @endif
    </x-panel>
@endsection
