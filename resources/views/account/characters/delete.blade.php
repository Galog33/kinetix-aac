@extends('layouts.app')

@section('title', __('Excluir Personagem'))

@section('content')
    <x-panel title="{{ __('Excluir Personagem') }}" icon="trash-2">
        <x-back-link :href="route('account')" class="mb-3">{{ __('Voltar para Conta') }}</x-back-link>

        @if ($scheduled)
            <x-card class="mb-3 text-xs">
                <p><strong>{{ $character->name }}</strong> {{ __('já está agendado para exclusão em') }} <strong><x-date :value="$scheduled->delete_at" /></strong>.</p>
                <form method="POST" action="{{ route('account.characters.delete.cancel', $character->id) }}" class="mt-2">
                    @csrf
                    <x-button size="sm">{{ __('Cancelar exclusão') }}</x-button>
                </form>
            </x-card>
        @else
            <x-alert type="error" icon="triangle-alert" title="{{ __('Aviso') }}" class="mb-3 text-[11px]"><p>{{ __('Você está prestes a agendar') }} <strong>{{ $character->name }}</strong> {{ __('para exclusão. O personagem será excluído permanentemente após o período de espera') }}{{ $days > 0 ? ' '.__('de').' '.$days.' '.($days === 1 ? __('dia') : __('dias')) : '' }}. {{ __('Você pode cancelar esta operação antes da data de exclusão.') }}</p></x-alert>

            <form method="POST" action="{{ route('account.characters.destroy', $character->id) }}" data-require-filled>
                @csrf
                @method('DELETE')
                <x-table variant="info">
                    <tbody>
                        <tr><th>{{ __('Personagem') }}</th><td>{{ $character->name }}</td></tr>
                        <tr>
                            <th><label for="password" class="inline-flex items-center gap-1"><x-icon name="lock" class="w-3 h-3" />{{ __('Senha:') }}</label></th>
                            <td>
                                <x-field name="password" type="password" autocomplete="current-password" required class="py-1 max-w-xs" placeholder="{{ __('Digite a senha da sua conta') }}" />
                            </td>
                        </tr>
                    </tbody>
                </x-table>
                <div class="mt-3 flex justify-center gap-2">
                    <x-button variant="danger" size="sm" icon="trash-2" disabled>{{ __('Excluir personagem') }}</x-button>
                    <x-button variant="secondary" size="sm" :href="route('account')">{{ __('Voltar') }}</x-button>
                </div>
            </form>
        @endif
    </x-panel>
@endsection
