@extends('layouts.admin')

@section('title', $house->name)

@section('header')
    <x-admin.page-header :title="$house->name" :crumbs="['Jogadores' => null, 'Casas' => route('admin.houses')]"
        :description="($house->town_name ?? 'City '.$house->town_id).' · '.App\Support\DisplayNumber::format($house->size).' sqm'" />
@endsection

@section('content')
    <x-alert error="house" />

    @if ((int) $house->new_owner >= 0)
        <x-alert type="warning" icon="arrow-right-left" :title="$house->status[0]">
            @if ((int) $house->new_owner === 0)
                {{ $house->owner_name ?? 'O dono' }} Lose the house on the next server reset. The items in the house go to the depot.
            @else
                A casa passa para {{ $house->new_owner_name ?? 'the character '.$house->new_owner }} on the next server reboot. The items of the current owner go to his depot.
            @endif
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
        <x-admin.card title="Casa" icon="house" flush>
            <x-table variant="info">
                <tr><th>Situation</th><td><x-badge :variant="$house->status[1]" soft>{{ $house->status[0] }}</x-badge></td></tr>
                <tr><th>City</th><td>{{ $house->town_name ?? 'City '.$house->town_id }}</td></tr>
                <tr><th>Tamanho</th><td><x-number :value="$house->size" /> sqm · {{ $house->beds }} cama(s)</td></tr>
                <tr><th>Aluguel</th><td><x-gold :value="$house->rent" /> {{ $settings['rentPeriod'] }}</td></tr>
                @if ($house->guild_name)
                    <tr><th>Guildhall of</th><td><a href="{{ route('guilds.show', $house->guild_name) }}" class="rt-link" target="_blank" rel="noopener">{{ $house->guild_name }}</a></td></tr>
                @endif
                @if ((int) $house->bidder > 0)
                    <tr><th>Auction</th><td>Highest bid by {{ $house->bidder_name }}: <x-gold :value="$house->highest_bid" /> · ends <x-date :value="(int) $house->bid_end_date" format="datetime" /></td></tr>
                @endif
                <tr><th>Number</th><td>{{ $house->id }}</td></tr>
            </x-table>
        </x-admin.card>

        <x-admin.card title="Dono" icon="user" flush>
            @if ($house->owner_name)
                <x-table variant="info">
                    <tr><th>Character</th><td><x-character.link :name="$house->owner_name" external /> <span class="text-[11px] text-muted">· <x-character.summary :vocation="(int) $house->owner_vocation" :level="(int) $house->owner_level" /></span></td></tr>
                    <tr><th>Account</th><td><a href="{{ route('admin.players.show', $house->owner_account) }}" class="rt-link">View panel account</a></td></tr>
                    <tr><th>Last login</th><td><x-date :value="(int) $house->owner_lastlogin" format="relative" empty="Nunca" /></td></tr>
                    @if ($house->days_until_lost !== null)
                        <tr><th>Inatividade</th><td @class(['text-danger' => $house->days_until_lost <= App\Support\Houses::INACTIVE_WARNING_DAYS])>
                            @if ($house->days_until_lost > 0)
                                Lose the house if you stay longer {{ $house->days_until_lost }} day(s) without entering
                            @else
                                It's over. {{ $settings['loseAfterDays'] }} days without entering: lose on next reset
                            @endif
                        </td></tr>
                    @endif
                    <tr><th>Rent paid up to</th><td><x-date :value="(int) $house->paid" format="date" empty="—" /></td></tr>
                    <tr><th>Warnings of delay</th><td @class(['text-danger' => (int) $house->warnings > 0])>{{ (int) $house->warnings > 0 ? $house->warnings.' of 7 (the house is lost on the seventh)' : 'None' }}</td></tr>
                </x-table>
            @else
                <x-admin.empty icon="house">Casa sem dono.</x-admin.empty>
            @endif
        </x-admin.card>
    </div>

    @if ($canManage && $settings['transferOnRestart'])
        <x-admin.card title="Mudar de dono" icon="arrow-right-left">
            @if ((int) $house->new_owner >= 0)
                <form method="POST" action="{{ route('admin.houses.cancel', $house->id) }}" class="flex flex-wrap items-center justify-between gap-2"
                    data-confirm="Cancel {{ (int) $house->new_owner === 0 ? 'the eviction' : 'the transfer' }}? The house remains as it is.">
                    @csrf
                    <p class="text-xs text-muted">You've already got a change scheduled.</p>
                    <x-button variant="secondary" size="sm" icon="undo-2">Desmarcar</x-button>
                </form>
            @else
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <form method="POST" action="{{ route('admin.houses.transfer', $house->id) }}" class="space-y-2"
                        data-confirm="Transfer {{ $house->name }} to another character at the next restart?">
                        @csrf
                        <p class="text-xs font-semibold">Transfer to another character</p>
                        <x-field name="character" label="Character" mark="required" maxlength="30" required placeholder="Exact name" icon="user" />
                        <x-field name="reason" id="transfer-reason" label="Reason" mark="required" minlength="5" maxlength="255" required placeholder="Ex.: Ticket #123, registered purchase" />
                        <div class="flex justify-end"><x-button size="sm" icon="arrow-right-left">Mark Transfer</x-button></div>
                    </form>
                    @if ((int) $house->owner > 0)
                        <form method="POST" action="{{ route('admin.houses.evict', $house->id) }}" class="space-y-2"
                            data-confirm="Evict {{ $house->owner_name }} from {{ $house->name }}? The house becomes available at the next restart." data-confirm-variant="danger">
                            @csrf
                            <p class="text-xs font-semibold">Despejar o dono</p>
                            <x-field name="reason" id="evict-reason" label="Reason" mark="required" minlength="5" maxlength="255" required placeholder="E.g. House used to cheat other players" />
                            <div class="flex justify-end"><x-button variant="danger" size="sm" icon="door-open">Marcar despejo</x-button></div>
                        </form>
                    @endif
                </div>
                <p class="mt-3 text-[11px] text-muted">Nothing changes now: the server applies on the next reboot and takes the items from the house to the depot of the current owner.</p>
            @endif
        </x-admin.card>
    @endif

    <x-admin.card title="Panel History" icon="history" flush>
        @if ($history->isEmpty())
            <x-admin.empty icon="history">No staff action in this house.</x-admin.empty>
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
