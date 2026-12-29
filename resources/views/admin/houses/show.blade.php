@extends('layouts.admin')

@section('title', $house->name)

@section('header')
    <x-admin.page-header :title="$house->name" :crumbs="[__('Jogadores') => null, __('Casas') => route('admin.houses')]"
        :description="($house->town_name ?? __('Cidade :id', ['id' => $house->town_id])).' · '.App\Support\DisplayNumber::format($house->size).' sqm'" />
@endsection

@section('content')
    <x-alert error="house" />

    @if ((int) $house->new_owner >= 0)
        <x-alert type="warning" icon="arrow-right-left" :title="$house->status[0]">
            @if ((int) $house->new_owner === 0)
                {{ $house->owner_name ?? 'O dono' }} {{ __('perde a casa na próxima reinicialização do servidor. Os itens da casa vão para o depot.') }}
            @else
                {{ __('A casa passa para') }} {{ $house->new_owner_name ?? __('o personagem').' '.$house->new_owner }} {{ __('na próxima reinicialização do servidor. Os itens do dono atual vão para o depot dele.') }}
            @endif
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
        <x-admin.card :title="__('Casa')" icon="house" flush>
            <x-table variant="info">
                <tr><th>{{ __('Situação') }}</th><td><x-badge :variant="$house->status[1]" soft>{{ $house->status[0] }}</x-badge></td></tr>
                <tr><th>{{ __('Cidade') }}</th><td>{{ $house->town_name ?? __('Cidade').' '.$house->town_id }}</td></tr>
                <tr><th>{{ __('Tamanho') }}</th><td><x-number :value="$house->size" /> sqm · {{ $house->beds }} {{ __('cama(s)') }}</td></tr>
                <tr><th>{{ __('Aluguel') }}</th><td><x-gold :value="$house->rent" /> {{ $settings['rentPeriod'] }}</td></tr>
                @if ($house->guild_name)
                    <tr><th>{{ __('Guildhall de') }}</th><td>@if ($settings['guildPages'])<a href="{{ route('guilds.show', $house->guild_name) }}" class="rt-link" target="_blank" rel="noopener">{{ $house->guild_name }}</a>@else{{ $house->guild_name }}@endif</td></tr>
                @endif
                @if ((int) $house->bidder > 0)
                    <tr><th>{{ __('Leilão') }}</th><td>{{ __('Maior lance de') }} {{ $house->bidder_name }}: <x-gold :value="$house->highest_bid" /> · {{ __('termina') }} <x-date :value="(int) $house->bid_end_date" format="datetime" /></td></tr>
                @endif
                @if (($house->leaves_at ?? 0) > 0)
                    <tr><th>{{ __('Mudança') }}</th><td>
                        @if ($house->next_name)
                            {{ $house->next_accepted ? __('Passa para') : __('Oferecida a') }} {{ $house->next_name }} {{ __('por') }} <x-gold :value="$house->next_price" /> ·
                        @else
                            {{ __('O dono sai da casa') }} ·
                        @endif
                        <x-date :value="(int) $house->leaves_at" format="datetime" />
                    </td></tr>
                @endif
                <tr><th>{{ __('Número') }}</th><td>{{ $house->id }}</td></tr>
            </x-table>
        </x-admin.card>

        <x-admin.card :title="__('Dono')" icon="user" flush>
            @if ($house->owner_name)
                <x-table variant="info">
                    <tr><th>{{ __('Personagem') }}</th><td><x-character.link :name="$house->owner_name" external /> <span class="text-[11px] text-muted">· <x-character.summary :vocation="(int) $house->owner_vocation" :level="(int) $house->owner_level" /></span></td></tr>
                    <tr><th>{{ __('Conta') }}</th><td><a href="{{ route('admin.players.show', $house->owner_account) }}" class="rt-link">{{ __('Ver conta no painel') }}</a></td></tr>
                    <tr><th>{{ __('Último login') }}</th><td><x-date :value="(int) $house->owner_lastlogin" format="relative" :empty="__('Nunca')" /></td></tr>
                    @if ($house->days_until_lost !== null)
                        <tr><th>{{ __('Inatividade') }}</th><td @class(['text-danger' => $house->days_until_lost <= App\Support\Houses::INACTIVE_WARNING_DAYS])>
                            @if ($house->days_until_lost > 0)
                                {{ __('Perde a casa se ficar mais') }} {{ $house->days_until_lost }} {{ __('dia(s) sem entrar') }}
                            @else
                                {{ __('Já passou de') }} {{ $settings['loseAfterDays'] }} {{ __('dias sem entrar: perde na próxima reinicialização') }}
                            @endif
                        </td></tr>
                    @endif
                    <tr><th>{{ __('Aluguel pago até') }}</th><td><x-date :value="(int) $house->paid" format="date" empty="—" /></td></tr>
                    <tr><th>{{ __('Avisos de atraso') }}</th><td @class(['text-danger' => (int) $house->warnings > 0])>{{ (int) $house->warnings > 0 ? __(':warnings de 7 (no 7º perde a casa)', ['warnings' => $house->warnings]) : __('Nenhum') }}</td></tr>
                </x-table>
            @else
                <x-admin.empty icon="house">{{ __('Casa sem dono.') }}</x-admin.empty>
            @endif
        </x-admin.card>
    </div>

    @if ($canManage && ! $settings['blocked'])
        <x-admin.card :title="__('Mudar de dono')" icon="arrow-right-left">
            @if ((int) $house->new_owner >= 0)
                <form method="POST" action="{{ route('admin.houses.cancel', $house->id) }}" class="flex flex-wrap items-center justify-between gap-2"
                    data-confirm="{{ __('Desmarcar :new_owner? A casa continua como está.', ['new_owner' => (int) $house->new_owner === 0 ? __('o despejo') : __('a transferência')]) }}">
                    @csrf
                    <p class="text-xs text-muted">{{ __('Já tem uma mudança marcada. Desmarque antes de marcar outra.') }}</p>
                    <x-button variant="secondary" size="sm" icon="undo-2">{{ __('Desmarcar') }}</x-button>
                </form>
            @else
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <form method="POST" action="{{ route('admin.houses.transfer', $house->id) }}" class="space-y-2"
                        data-confirm="{{ __('Passar :name para outro personagem na próxima reinicialização?', ['name' => $house->name]) }}">
                        @csrf
                        <p class="text-xs font-semibold">{{ __('Transferir para outro personagem') }}</p>
                        <x-field name="character" label="{{ __('Personagem') }}" mark="required" maxlength="30" required placeholder="{{ __('Nome exato') }}" icon="user" />
                        <x-field name="reason" id="transfer-reason" label="{{ __('Motivo') }}" mark="required" minlength="5" maxlength="255" required placeholder="{{ __('Ex.: Ticket #123, compra registrada') }}" />
                        <div class="flex justify-end"><x-button size="sm" icon="arrow-right-left">{{ __('Marcar transferência') }}</x-button></div>
                    </form>
                    @if ((int) $house->owner > 0)
                        <form method="POST" action="{{ route('admin.houses.evict', $house->id) }}" class="space-y-2"
                            data-confirm="{{ __('Despejar :owner_name de :name? A casa fica livre na próxima reinicialização.', ['owner_name' => $house->owner_name, 'name' => $house->name]) }}" data-confirm-variant="danger">
                            @csrf
                            <p class="text-xs font-semibold">{{ __('Despejar o dono') }}</p>
                            <x-field name="reason" id="evict-reason" label="{{ __('Motivo') }}" mark="required" minlength="5" maxlength="255" required placeholder="{{ __('Ex.: Casa usada para trapar outros jogadores') }}" />
                            <div class="flex justify-end"><x-button variant="danger" size="sm" icon="door-open">{{ __('Marcar despejo') }}</x-button></div>
                        </form>
                    @endif
                </div>
                <p class="mt-3 text-[11px] text-muted">{{ __('Nada muda agora: o servidor aplica na próxima reinicialização e leva os itens da casa para o depot do dono atual.') }}</p>
            @endif
        </x-admin.card>
    @endif

    <x-admin.card title="{{ __('Histórico no painel') }}" icon="history" flush>
        @if ($history->isEmpty())
            <x-admin.empty icon="history">{{ __('Nenhuma ação da equipe nesta casa.') }}</x-admin.empty>
        @else
            <x-timeline>
                @foreach ($history as $log)
                    <x-timeline.item :title="$log->actionLabel()" icon="arrow-right-left" :variant="$log->isSensitive() ? 'warning' : 'neutral'" :date="$log->created_at" :by="$log->actor?->name">
                        @if ($log->reason)<p>{{ $log->reason }}</p>@endif
                        @foreach ($log->details() as $label => $value)
                            <p class="text-[11px] text-muted">{{ $label }}: {{ $value }}</p>
                        @endforeach
                    </x-timeline.item>
                @endforeach
            </x-timeline>
        @endif
    </x-admin.card>
@endsection
