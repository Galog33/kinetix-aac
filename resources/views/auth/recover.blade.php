@extends('layouts.app')

@section('title', __('Perdeu a Conta?'))

@section('content')
    <x-panel title="{{ __('Perdeu a Conta?') }}" icon="key-round">
        <p class="text-xs mb-4">{{ __('Informe o e-mail da conta. Enviaremos um link para você definir uma nova senha.') }}</p>
        <x-status />

        <form method="POST" action="{{ route('password.email') }}" class="grid grid-cols-1 md:grid-cols-[1fr_auto] gap-4 items-start">
            @csrf
            <x-field name="email" :label="__('E-mail')" type="email" icon="mail" :placeholder="__('seu@email.com')" autocomplete="email" required autofocus />
            <x-button size="lg" icon="mail" class="md:mt-[21px]">{{ __('Enviar link') }}</x-button>
        </form>
    </x-panel>

    <x-panel :title="__('Tenho uma Recovery Key')" icon="key-round">
        <p class="text-xs mb-4">{{ __('Sem acesso ao e-mail? Use a Recovery Key da conta para definir uma nova senha. Cada chave vale uma vez.') }}</p>
        <form method="POST" action="{{ route('password.recovery-key') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @csrf
            <x-field name="account" label="{{ __('Nome da Conta') }}" icon="user" autocomplete="username" required />
            <x-field name="recovery_key" label="Recovery Key" icon="key-round" :placeholder="__('XXXXX-XXXXX-XXXXX-XXXXX')" autocomplete="off" required />
            <x-field name="password" label="{{ __('Nova Senha') }}" type="password" icon="lock" autocomplete="new-password" strength required />
            <x-field name="password_confirmation" label="{{ __('Repita a Nova Senha') }}" type="password" icon="lock" autocomplete="new-password" required />
            <div class="md:col-span-2 flex justify-center">
                <x-button size="lg" icon="key-round">{{ __('Trocar Senha') }}</x-button>
            </div>
        </form>
    </x-panel>

    <x-panel :title="__('Sem e-mail e sem Recovery Key')" icon="shield-question">
        <p class="text-xs mb-3">{{ __('Perdeu o acesso ao e-mail e não tem a Recovery Key? Abra um pedido de recuperação: a equipe confere as provas de que a conta é sua e responde no e-mail que você informar.') }}</p>
        <x-button :href="route('support.recovery')" variant="secondary" icon="life-buoy">{{ __('Pedir recuperação à equipe') }}</x-button>
    </x-panel>
@endsection
