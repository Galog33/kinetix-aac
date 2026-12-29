@extends('layouts.app')

@section('title', __('Criar Conta'))

@section('content')
    <x-panel title="{{ __('Criar Conta') }}" icon="user-plus">
        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="name" label="{{ __('Nome da Conta') }}" icon="user" placeholder="{{ __('Letras e números') }}" hint="{{ __('De 3 a 32 caracteres, só letras e números.') }}" autocomplete="username" minlength="3" maxlength="32" required autofocus />
                <x-field name="email" :label="__('E-mail')" type="email" icon="mail" :placeholder="__('seu@email.com')" autocomplete="email" required />
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="password" label="{{ __('Senha') }}" type="password" icon="lock" placeholder="{{ __('Mínimo de 8 caracteres') }}" autocomplete="new-password" strength required />
                <x-field name="password_confirmation" label="{{ __('Confirmar Senha') }}" type="password" icon="lock" placeholder="{{ __('Repita sua senha') }}" autocomplete="new-password" required />
            </div>

            <div class="pt-2 border-t border-line space-y-3">
                <x-checkbox name="terms" :checked="old('terms')" required>
                    {{ __('Li e aceito as') }} <a href="{{ route('legal.show', 'rules') }}" target="_blank" class="rt-link">{{ __('Regras do Jogo') }}</a>, <a href="{{ route('legal.show', 'agreement') }}" target="_blank" class="rt-link">{{ __('Contrato de Serviço') }}</a> {{ __('e') }} <a href="{{ route('legal.show', 'privacy') }}" target="_blank" class="rt-link">{{ __('Política de Privacidade') }}</a>
                </x-checkbox>
            </div>

            <div class="flex justify-center">
                <x-button size="lg" icon="user-plus">{{ __('Criar conta') }}</x-button>
            </div>
        </form>

        <div class="rt-divider"><span>OU</span></div>
        <p class="text-center text-xs">{{ __('Já tem conta?') }} <a href="{{ route('login') }}" class="rt-link font-semibold">{{ __('Entrar') }}</a></p>
    </x-panel>
@endsection
