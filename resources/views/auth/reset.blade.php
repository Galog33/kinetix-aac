@extends('layouts.app')

@section('title', __('Nova senha'))

@section('content')
    <x-panel title="{{ __('Definir nova senha') }}" icon="lock">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" :label="__('E-mail')" type="email" icon="mail" :value="$email" autocomplete="email" required />
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="password" label="{{ __('Nova senha') }}" type="password" icon="lock" placeholder="{{ __('Mínimo de 8 caracteres') }}" autocomplete="new-password" strength required />
                <x-field name="password_confirmation" label="{{ __('Confirmar nova senha') }}" type="password" icon="lock" placeholder="{{ __('Repita a nova senha') }}" autocomplete="new-password" required />
            </div>
            <div class="flex justify-center">
                <x-button size="lg" icon="key-round">{{ __('Redefinir senha') }}</x-button>
            </div>
        </form>
    </x-panel>
@endsection
