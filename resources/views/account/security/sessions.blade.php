@extends('layouts.app')

@section('title', __('Sessões Ativas'))

@section('content')
    <x-panel title="{{ __('Sessões Ativas') }}" icon="shield-check">
        <x-status />
        <x-back-link :href="route('account.manage')" class="mb-3">{{ __('Voltar para Gerenciar Conta') }}</x-back-link>

        <x-card class="mb-3 text-[11px]">{{ __('Estes são os navegadores conectados à sua conta no site. Se não reconhecer algum, encerre a sessão e troque sua senha.') }}</x-card>

        <div class="space-y-2">
            @foreach ($sessions as $s)
                <div class="mng-row">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full border border-line bg-parchment"><x-icon :name="$s->mobile ? 'zap' : 'eye'" class="w-3.5 h-3.5" /></span>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold">{{ $s->agent }} @if ($s->current)<x-badge variant="success" class="ml-1">{{ __('ESTA SESSÃO') }}</x-badge>@endif</p>
                        <p class="text-[10px] text-muted">IP {{ $s->ip ?? '—' }} {{ __('· Última atividade') }} <x-date :value="$s->last" format="relative" /></p>
                    </div>
                    @unless ($s->current)
                        <form method="POST" action="{{ route('account.sessions.destroy', $s->id) }}">@csrf @method('DELETE')
                            <x-button variant="danger" size="sm">{{ __('Encerrar') }}</x-button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
            <p class="text-[10px] text-muted">{{ __('Client do jogo:') }} <strong>{{ $clientSessions }}</strong> {{ $clientSessions === 1 ? __('login ativo') : __('logins ativos') }}. {{ __('Encerrar as outras sessões também desconecta o client na próxima entrada.') }}</p>
            <form method="POST" action="{{ route('account.sessions.others') }}" data-confirm="{{ __('Encerrar todas as outras sessões?') }}">@csrf @method('DELETE')
                <x-button variant="danger" size="sm" :disabled="$sessions->count() < 2 && ! $clientSessions">{{ __('Encerrar todas as outras') }}</x-button>
            </form>
        </div>
    </x-panel>
@endsection
