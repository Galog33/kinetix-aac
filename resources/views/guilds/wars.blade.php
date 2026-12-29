@extends('layouts.app')

@section('title', 'Wars — '.$guild->name)

@section('content')
    <x-panel :title="'Wars — '.$guild->name" icon="swords">
        <x-status />
        <x-alert error="war" class="mb-3" />
        <div class="mb-3 flex flex-wrap gap-2">
            <x-back-link :href="route('guilds.show', $guild->name)">Back to the Guild</x-back-link>
            <x-button variant="secondary" size="sm" icon="trophy" :href="route('guild-wars')">All Wars</x-button>
        </div>

        @if ($canManage)
            <p class="mb-2 text-xs font-semibold">Invitations received</p>
            @forelse ($received as $w)
                <x-guild-war.invite :war="$w" :opponent="$w->name1">
                    <form method="POST" action="{{ route('guilds.wars.accept', [$guild->name, $w->id]) }}" data-confirm="Aceitar a guerra contra {{ $w->name1 }}? Ela começa agora e dura {{ $w->duration_days }} dias.">
                        @csrf
                        <x-button variant="success" size="sm" icon="check">Aceitar</x-button>
                    </form>
                    <form method="POST" action="{{ route('guilds.wars.decline', [$guild->name, $w->id]) }}" data-confirm="Recusar a guerra de {{ $w->name1 }}?">
                        @csrf
                        <x-button variant="danger" size="sm" icon="x">Recusar</x-button>
                    </form>
                </x-guild-war.invite>
            @empty
                <p class="mb-3 text-xs text-muted">No war invitations received.</p>
            @endforelse

            <p class="mb-2 mt-3 text-xs font-semibold">Invitations sent</p>
            @forelse ($sent as $w)
                <x-guild-war.invite :war="$w" :opponent="$w->name2">
                    <form method="POST" action="{{ route('guilds.wars.cancel', [$guild->name, $w->id]) }}" data-confirm="Cancelar o convite de guerra para {{ $w->name2 }}?">
                        @csrf
                        <x-button variant="secondary" size="sm" icon="x">Cancel</x-button>
                    </form>
                </x-guild-war.invite>
            @empty
                <p class="mb-3 text-xs text-muted">No invitation to war sent.</p>
            @endforelse

            <x-card title="Declare War" class="mt-3">
                <form method="POST" action="{{ route('guilds.wars.store', $guild->name) }}" class="space-y-3">
                    @csrf
                    <x-field name="enemy" label="Enemy Guild" icon="shield" maxlength="29" required placeholder="guild name" />
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <x-field name="frags" type="number" label="Kills para vencer" :value="old('frags', 100)" :min="$fragsMin" :max="$fragsMax" required hint="Entre {{ $fragsMin }} e {{ $fragsMax }}." />
                        <x-field name="days" type="number" label="Duration (days)" :value="old('days', 30)" :min="$daysMin" :max="$daysMax" required hint="Entre {{ $daysMin }} e {{ $daysMax }}." />
                    </div>
                    <p class="text-[11px] text-muted">The other guild has {{ $inviteHours }} horas para aceitar. A guerra acaba quando um lado chega ao limite de kills ou quando o prazo termina; no jogo, ela vale para quem entrar depois de começar.</p>
                    <div class="flex justify-end"><x-button icon="swords">Declare War</x-button></div>
                </form>
            </x-card>
        @endif
    </x-panel>

    <x-panel title="Active Wars" icon="zap">
        <x-alert error="surrender" class="mb-3" />
        <x-alert error="password" class="mb-3" />
        @forelse ($active as $w)
            <x-guild-war.card :war="$w" />
            @if ($canManage)
                <form method="POST" action="{{ route('guilds.wars.surrender', [$guild->name, $w->id]) }}" class="mb-3 flex flex-wrap items-center justify-end gap-2" data-confirm="The other guild wins the war, regardless of the score.">
                    @csrf
                    <x-field name="password" :id="'surrender-password-'.$w->id" type="password" class="max-w-48" placeholder="Account password" autocomplete="current-password" required />
                    <x-button variant="danger" size="sm" icon="flag">Render-se</x-button>
                </form>
            @endif
        @empty
            <x-empty compact>No active war.</x-empty>
        @endforelse
    </x-panel>

    <x-panel title="History" icon="hourglass">
        @forelse ($history as $w)
            <x-guild-war.card :war="$w" />
        @empty
            <x-empty compact>No war ended.</x-empty>
        @endforelse
    </x-panel>
@endsection
