@extends('layouts.app')

@section('title', __('Informações do servidor e rates'))

{{--
    Info do Servidor com mundos do Kinetix: PvP, rates e server save de cada um, e as regras que valem em todos.
    Os números escritos aqui são fixos no servidor (crates/kinetix-game: pvp.rs, growth.rs e house/auction.rs).
--}}
@section('content')
    <x-panel :title="__('Informações dos Mundos')" icon="book-open">
        <ul class="space-y-1.5 text-xs">
            <li>{{ __('Cada mundo tem o seu tipo de PvP e as suas rates.') }}</li>
            <li>{{ __('Personagens até o level') }} <strong>7</strong> {{ __('não atacam outros jogadores nem são atacados por eles.') }}</li>
        </ul>
    </x-panel>

    @foreach ($worlds as $world)
        <x-panel :title="$world['name']" icon="zap">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                <a href="{{ route('worlds.show', $world['name']) }}" class="rt-link font-semibold">{{ __('Ver o mundo e quem está online') }}</a>
                <x-world.pvp-badge :type="$world['pvp']" />
            </div>
            @if ($world['rates'])
                <x-world.rates :rates="$world['rates']" />
            @else
                <p class="text-xs text-muted">{{ __('Rates não disponíveis.') }}</p>
            @endif
            @if ($world['saveTime'])
                <p class="mt-2 text-xs">{{ __('Server save todos os dias às') }} <strong>{{ $world['saveTime'] }}</strong> ({{ __(config('ot.server_info.timezone_label')) }}).</p>
            @endif
            @if ($world['houses']['level'] > 0)
                <p class="mt-2 text-xs">{{ __('Para conseguir uma casa neste mundo é preciso ter level') }} <strong>{{ $world['houses']['level'] }}</strong>.</p>
            @endif
            @if ($world['houses']['daysAway'] > 0)
                <p class="mt-2 text-xs">{{ __('Se nenhum personagem da sua conta entrar neste mundo por') }} <strong>{{ $world['houses']['daysAway'] }} {{ $world['houses']['daysAway'] === 1 ? __('dia') : __('dias') }}</strong>, {{ __('você perde a casa. Os itens vão para o inbox, e guildhalls não são afetadas.') }}</p>
            @endif
        </x-panel>
    @endforeach

    <x-panel :title="__('Casas')" icon="key-round">
        <x-table>
            <tbody>
                <tr><td>{{ __('Como conseguir') }}</td><td class="text-right font-semibold">{{ __('Leilão de 7 dias ou transferência') }}</td></tr>
                <tr><td>{{ __('Quem pode ter') }}</td><td class="text-right font-semibold">{{ __('Conta VIP') }}</td></tr>
                <tr><td>{{ __('Limite por conta') }}</td><td class="text-right font-semibold">{{ __('3 casas e 1 guildhall (só líder de guild)') }}</td></tr>
                <tr><td>{{ __('Aluguel') }}</td><td class="text-right font-semibold">{{ __('A cada 30 dias, pago pelo banco') }}</td></tr>
            </tbody>
        </x-table>
        <p class="mt-2 text-[11px]"><strong>{{ __('Nota:') }}</strong> {{ __('sem dinheiro no banco para o aluguel, você recebe avisos por 7 dias. Depois perde a casa e fica 30 dias sem poder conseguir outra. Quando a VIP acaba, a casa também é perdida.') }}</p>
        <p class="mt-3 mb-1 text-xs font-semibold">{{ __('Comandos de Casa') }}</p>
        <x-world.house-commands />
    </x-panel>

    <x-panel :title="__('Stamina')" icon="hourglass">
        <p class="mb-1 text-xs font-semibold">{{ __('Efeitos de Stamina') }}</p>
        <x-world.stamina-effects />
        <p class="mt-3 mb-1 text-xs font-semibold">{{ __('Regeneração (+1 minuto de stamina)') }}</p>
        <x-table>
            <thead><tr><th>{{ __('Condição') }}</th><th class="text-right">{{ __('Até 39:00') }}</th><th class="text-right">{{ __('Acima de 39:00') }}</th></tr></thead>
            <tbody>
                <tr><td>{{ __('Offline, depois dos primeiros 10 minutos') }}</td><td class="text-right">{{ __('A cada 3 min') }}</td><td class="text-right">{{ __('A cada 6 min') }}</td></tr>
                @if ($resting)<tr><td>{{ __('Em área de descanso (só Conta VIP)') }}</td><td class="text-right">{{ __('A cada') }} {{ $resting['common'] }} min</td><td class="text-right">{{ __('A cada') }} {{ $resting['bonus'] }} min</td></tr>@endif
            </tbody>
        </x-table>
    </x-panel>

    @if ($skulls)
        <x-panel :title="__('Frags')" icon="skull">
            <p class="mb-2 text-xs">{{ __('Matar um jogador sem justificativa conta como frag nos mundos Open PvP e Retro Open PvP.') }}</p>
            <x-table>
                <thead><tr><th>{{ __('Frags para receber') }}</th><th class="text-right">Red Skull</th><th class="text-right">Black Skull</th></tr></thead>
                <tbody>
                    <tr><td>{{ __('Em 1 dia') }}</td><td class="text-right">{{ __(':number frags', ['number' => 3]) }}</td><td class="text-right">{{ __(':number frags', ['number' => 6]) }}</td></tr>
                    <tr><td>{{ __('Em 7 dias') }}</td><td class="text-right">{{ __(':number frags', ['number' => 5]) }}</td><td class="text-right">{{ __(':number frags', ['number' => 10]) }}</td></tr>
                    <tr><td>{{ __('Em 30 dias') }}</td><td class="text-right">{{ __(':number frags', ['number' => 10]) }}</td><td class="text-right">{{ __(':number frags', ['number' => 20]) }}</td></tr>
                    <tr><td>{{ __('Duração da skull') }}</td><td class="text-right">{{ __('30 dias') }}</td><td class="text-right">{{ __('45 dias') }}</td></tr>
                </tbody>
            </x-table>
            <p class="mt-2 text-[11px]"><strong>{{ __('Nota:') }}</strong> {{ __('cada novo frag com a skull faz a duração recomeçar.') }}</p>
        </x-panel>
    @endif
@endsection
