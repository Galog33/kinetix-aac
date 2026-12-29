@extends('layouts.app')

@section('title', __('Alterar Senha'))

@section('content')
    <x-panel title="{{ __('Alterar Senha') }}" icon="key-round">
        <x-status />
        <x-back-link :href="route('account.manage')" class="mb-3">{{ __('Voltar para Gerenciar Conta') }}</x-back-link>

        <x-card class="mb-4 text-[11px]">{{ __('Use uma senha forte, que você não usa em outros sites. Ao trocar a senha, as outras sessões do site e do client são encerradas.') }}</x-card>

        <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4">
            @csrf
            <x-field name="current_password" label="{{ __('Senha atual') }}" type="password" icon="lock" autocomplete="current-password" required autofocus />
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="password" label="{{ __('Nova senha') }}" type="password" icon="lock" placeholder="{{ __('Mínimo de 8 caracteres') }}" autocomplete="new-password" strength required />
                <x-field name="password_confirmation" label="{{ __('Confirmar nova senha') }}" type="password" icon="lock" placeholder="{{ __('Repita a nova senha') }}" autocomplete="new-password" required />
            </div>
            <div class="flex justify-center"><x-button size="lg" icon="key-round">{{ __('Alterar Senha') }}</x-button></div>
        </form>
    </x-panel>
@endsection
