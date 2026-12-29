@extends('layouts.app')

@section('title', __('Guerras —').' '.$guild->name)

@section('content')
    <x-panel :title="__('Guerras — :guild', ['guild' => $guild->name])" icon="swords">
        <x-status />
        <x-alert error="war" class="mb-3" />
        <div class="mb-3 flex flex-wrap gap-2">
            <x-back-link :href="route('guilds.show', $guild->name)">{{ __('Voltar para a Guilda') }}</x-back-link>
            <x-button variant="secondary" size="sm" icon="trophy" :href="route('guild-wars')">{{ __('Todas as Guerras') }}</x-button>
        </div>

        @if ($readOnly)
            <x-guild.in-game />
            @foreach ($declared as $w)
                @if ($loop->first)<p class="mb-2 mt-3 text-xs font-semibold">{{ __('Declarações de guerra') }}</p>@endif
                <x-guild-war.invite :war="$w" :opponent="$w->guild1 === (int) $guild->id ? $w->name2 : $w->name1" />
            @endforeach
        @endif

        @if ($canManage)
            <p class="mb-2 text-xs font-semibold">{{ __('Convites recebidos') }}</p>
            @forelse ($received as $w)
                <x-guild-war.invite :war="$w" :opponent="$w->name1">
                    <form method="POST" action="{{ route('guilds.wars.accept', [$guild->name, $w->id]) }}" data-confirm="{{ __('Aceitar a guerra contra :name1? Ela começa agora e dura :duration_days dias.', ['name1' => $w->name1, 'duration_days' => $w->duration_days]) }}">
                        @csrf
                        <x-button variant="success" size="sm" icon="check">{{ __('Aceitar') }}</x-button>
                    </form>
                    <form method="POST" action="{{ route('guilds.wars.decline', [$guild->name, $w->id]) }}" data-confirm="{{ __('Recusar a guerra de :name1?', ['name1' => $w->name1]) }}">
                        @csrf
                        <x-button variant="danger" size="sm" icon="x">{{ __('Recusar') }}</x-button>
                    </form>
                </x-guild-war.invite>
            @empty
                <p class="mb-3 text-xs text-muted">{{ __('Nenhum convite de guerra recebido.') }}</p>
            @endforelse

            <p class="mb-2 mt-3 text-xs font-semibold">{{ __('Convites enviados') }}</p>
            @forelse ($sent as $w)
                <x-guild-war.invite :war="$w" :opponent="$w->name2">
                    <form method="POST" action="{{ route('guilds.wars.cancel', [$guild->name, $w->id]) }}" data-confirm="{{ __('Cancelar o convite de guerra para :name2?', ['name2' => $w->name2]) }}">
                        @csrf
                        <x-button variant="secondary" size="sm" icon="x">{{ __('Cancelar') }}</x-button>
                    </form>
                </x-guild-war.invite>
            @empty
                <p class="mb-3 text-xs text-muted">{{ __('Nenhum convite de guerra enviado.') }}</p>
            @endforelse

            <x-card title="{{ __('Declarar guerra') }}" class="mt-3">
                <form method="POST" action="{{ route('guilds.wars.store', $guild->name) }}" class="space-y-3">
                    @csrf
                    <x-field name="enemy" label="{{ __('Guilda inimiga') }}" icon="shield" maxlength="29" required placeholder="{{ __('Nome da guilda') }}" />
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <x-field name="frags" type="number" :label="__('Kills para vencer')" :value="old('frags', 100)" :min="$fragsMin" :max="$fragsMax" required :hint="__('Entre :fragsmin e :fragsmax.', ['fragsmin' => $fragsMin, 'fragsmax' => $fragsMax])" />
                        <x-field name="days" type="number" label="{{ __('Duração (dias)') }}" :value="old('days', 30)" :min="$daysMin" :max="$daysMax" required :hint="__('Entre :daysmin e :daysmax.', ['daysmin' => $daysMin, 'daysmax' => $daysMax])" />
                    </div>
                    <p class="text-[11px] text-muted">{{ __('A outra guilda tem') }} {{ $inviteHours }} {{ __('horas para aceitar. A guerra acaba quando um lado chega ao limite de kills ou quando o prazo termina; no jogo, ela vale para quem entrar depois de começar.') }}</p>
                    <div class="flex justify-end"><x-button icon="swords">{{ __('Declarar Guerra') }}</x-button></div>
                </form>
            </x-card>
        @endif
    </x-panel>

    <x-panel title="{{ __('Guerras Ativas') }}" icon="zap">
        <x-alert error="surrender" class="mb-3" />
        <x-alert error="password" class="mb-3" />
        @forelse ($active as $w)
            <x-guild-war.card :war="$w" />
            @if ($canManage)
                <form method="POST" action="{{ route('guilds.wars.surrender', [$guild->name, $w->id]) }}" class="mb-3 flex flex-wrap items-center justify-end gap-2" data-confirm="{{ __('Render-se? A outra guilda vence a guerra, independente do placar. Isso não pode ser desfeito.') }}">
                    @csrf
                    <x-field name="password" :id="'surrender-password-'.$w->id" type="password" class="max-w-48" placeholder="{{ __('Senha da conta') }}" autocomplete="current-password" required />
                    <x-button variant="danger" size="sm" icon="flag">{{ __('Render-se') }}</x-button>
                </form>
            @endif
        @empty
            <x-empty compact>{{ __('Nenhuma guerra ativa.') }}</x-empty>
        @endforelse
    </x-panel>

    <x-panel title="{{ __('Histórico') }}" icon="hourglass">
        @forelse ($history as $w)
            <x-guild-war.card :war="$w" />
        @empty
            <x-empty compact>{{ __('Nenhuma guerra encerrada.') }}</x-empty>
        @endforelse
    </x-panel>
@endsection
