@extends('layouts.app')

@section('title', __('Verificação em Duas Etapas'))

@section('content')
    <x-panel title="{{ __('Verificação em Duas Etapas') }}" icon="shield-check">
        <x-status />
        <form method="POST" action="{{ url('/login/2fa') }}" class="text-center">
            @csrf
            <x-icon :name="$method === 'app' ? 'lock' : 'mail'" class="mx-auto mb-2 w-9 h-9 text-gold" />
            <p class="mx-auto mb-3 max-w-md text-xs">
                @if ($method === 'app') {{ __('Digite o código de 6 dígitos do seu aplicativo autenticador.') }}
                @else {{ __('Enviamos um código de 6 dígitos para') }} <strong>{{ $email }}</strong>. {{ __('Ele vale por 10 minutos.') }}
                @endif
            </p>
            <x-code-input autofocus />
            <x-form.error name="code" />
            <div class="mt-4 flex justify-center gap-2">
                <x-button variant="secondary" :href="route('login')">{{ __('Cancelar') }}</x-button>
                @if ($method === 'email')<x-button variant="secondary" name="resend" value="1" formnovalidate>{{ __('Reenviar') }}</x-button>@endif
                <x-button>{{ __('Entrar') }}</x-button>
            </div>
            <p class="mt-4 text-[11px] text-muted">{{ __('Perdeu o acesso? Use a sua') }} <a href="{{ route('password.request') }}" class="rt-link">Recovery Key</a> {{ __('para trocar a senha e remover a verificação.') }}</p>
        </form>
    </x-panel>
@endsection
