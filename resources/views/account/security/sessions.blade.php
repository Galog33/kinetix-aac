@extends('layouts.app')

@section('title', 'Active Sessions')

@section('content')
    <x-panel title="Active Sessions" icon="shield-check">
        <x-status />
        <x-back-link :href="route('account.manage')" class="mb-3">Back to Manage Account</x-back-link>

        <x-card class="mb-3 text-[11px]">These are the browsers connected to your account on the site. If you do not recognize any, close the session and change your password.</x-card>

        <div class="space-y-2">
            @foreach ($sessions as $s)
                <div class="mng-row">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full border border-line bg-parchment"><x-icon :name="$s->mobile ? 'zap' : 'eye'" class="w-3.5 h-3.5" /></span>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold">{{ $s->agent }} @if ($s->current)<x-badge variant="success" class="ml-1">THIS SESSION</x-badge>@endif</p>
                        <p class="text-[10px] text-muted">IP {{ $s->ip ?? '—' }} · Last activity <x-date :value="$s->last" format="relative" /></p>
                    </div>
                    @unless ($s->current)
                        <form method="POST" action="{{ route('account.sessions.destroy', $s->id) }}">@csrf @method('DELETE')
                            <x-button variant="danger" size="sm">Encerrar</x-button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
            <p class="text-[10px] text-muted">Game client: <strong>{{ $clientSessions }}</strong> {{ $clientSessions === 1 ? 'login active' : 'logins ativos' }}. Encerrar as outras sessões também desconecta o client na próxima entrada.</p>
            <form method="POST" action="{{ route('account.sessions.others') }}" data-confirm="Shut down all the other sessions?">@csrf @method('DELETE')
                <x-button variant="danger" size="sm" :disabled="$sessions->count() < 2 && ! $clientSessions">Close all others</x-button>
            </form>
        </div>
    </x-panel>
@endsection
