@extends('layouts.app')

@section('title', __('Trocar Nome do Personagem'))

@section('content')
    <x-panel title="{{ __('Trocar Nome do Personagem') }}" icon="pencil-line">
        <x-back-link :href="route('account.requirements')" class="mb-3">{{ __('Voltar para Pendências') }}</x-back-link>

        <x-alert type="info" class="mb-3">
            <p class="whitespace-pre-line">{{ $requirement->message }}</p>
            <p class="mt-1 text-[11px]">{{ __('A troca é gratuita. Saia do jogo com o personagem antes de trocar. O nome antigo fica reservado por 6 meses, também para você.') }}</p>
        </x-alert>

        <form method="POST" action="{{ route('account.requirements.rename.update', $requirement) }}" class="space-y-3">
            @csrf
            <x-table variant="info">
                <tbody>
                    <tr><th>{{ __('Nome atual') }}</th><td class="font-semibold">{{ $requirement->player_name }}</td></tr>
                    <tr>
                        <th><label for="name">{{ __('Novo nome') }}</label></th>
                        <td>
                            <x-field name="name" required maxlength="29" autocomplete="off" autofocus class="max-w-xs"
                                hint="{{ __('De 2 a 29 letras, até 3 palavras, cada uma começando com maiúscula.') }}" />
                        </td>
                    </tr>
                </tbody>
            </x-table>
            <div class="flex gap-2 border-t border-line pt-3">
                <x-button size="sm" variant="secondary" :href="route('account.requirements')">{{ __('Cancelar') }}</x-button>
                <x-button size="sm" icon="check" data-confirm="{{ __('Trocar o nome do personagem? Essa troca não pode ser desfeita por aqui.') }}">{{ __('Trocar Nome') }}</x-button>
            </div>
        </form>
    </x-panel>
@endsection
