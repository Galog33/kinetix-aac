@props(['war', 'opponent'])
{{--
    Props:
    war: convite de guerra (objeto de App\Support\GuildWars::list: frags_limit, duration_days, start, expires;
         no Kinetix também fee1, fee2, comment e accepted)
    opponent: nome da outra guilda

    Convite de guerra pendente (enviado ou recebido); os botões vêm no slot.

    <x-guild-war.invite :war="$w" :opponent="$w->name1">
        <x-button size="sm" variant="success">Aceitar</x-button>
    </x-guild-war.invite>
--}}
<div {{ $attributes->class('gw-card flex flex-wrap items-center justify-between gap-2') }}>
    <div class="min-w-0 text-[11px] text-muted">
        <p class="flex items-center gap-1.5 text-xs text-ink">
            <x-icon name="swords" class="w-4 h-4" />
            <a href="{{ route('guilds.show', $opponent) }}" class="font-bold rt-link">{{ $opponent }}</a>
        </p>
        <p>{{ $war->frags_limit }} {{ __('kills para vencer') }} · {{ $war->duration_days }} {{ __('dias') }}</p>
        @if (isset($war->fee1))<x-guild-war.fees :war="$war" />@endif
        <p>
            {{ __('Enviado') }} <x-date :value="$war->start" format="relative" />
            @if ($war->expires) {{ __('· expira') }} <x-date :value="$war->expires" format="relative" />
            @elseif ($war->accepted ?? false) · {{ __('Aceita: começa no próximo server save, se as duas guildas tiverem o gold no banco.') }}
            @else · {{ __('Esperando resposta') }}
            @endif
        </p>
    </div>
    @if ($slot->isNotEmpty())<div class="flex flex-wrap gap-1.5">{{ $slot }}</div>@endif
</div>
