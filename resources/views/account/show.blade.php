@extends('layouts.app')

@section('title', 'My Account')

@php
    $world = $gameWorld->name;
    $mainId = $options->firstWhere('main', true)?->player_id;
    $dateFmt = fn ($d) => $d->locale('en')->translatedFormat('M d, Y, H:i:s');
@endphp

@section('content')
    {{-- Twitch --}}
    <x-panel title="Twitch" icon="twitch">
        <x-status />
        <x-account.freeze-notice :freeze="$accountFreeze" />
        <x-account.requirements-notice :requirements="$pendingRequirements" />
        <x-card class="flex flex-col sm:flex-row sm:items-center gap-3">
            <p class="flex-1 text-xs text-muted leading-relaxed">Link your Twitch account and, if you do live, sign your channel into the partner program.</p>
            <x-button size="sm" icon="twitch" :href="route('account.twitch')" class="shrink-0">Twitch</x-button>
        </x-card>
    </x-panel>

    {{-- Minhas Denúncias --}}
    <x-panel title="My Complaints" icon="file-warning">
        @if ($reports->isEmpty())
            <x-empty icon="file-warning">
                You haven't reported it yet.
            </x-empty>
        @else
            <div class="space-y-1.5">
                @foreach ($reports as $ticket)
                    <x-card as="a" compact href="{{ route('account.tickets.show', $ticket) }}" class="flex items-center justify-between gap-3">
                        <span class="min-w-0">
                            <span class="block truncate text-xs font-semibold text-link">#{{ $ticket->id }} — {{ $ticket->subject }}</span>
                            <span class="text-[10px] text-muted">{{ $ticket->reported_name ? 'Denunciado: '.$ticket->reported_name.' · ' : '' }}<x-date :value="$ticket->created_at" format="long" /></span>
                        </span>
                        <x-ticket.status :ticket="$ticket" />
                    </x-card>
                @endforeach
            </div>
        @endif
        <p class="mt-3 text-center"><a href="{{ route('account.tickets.create', ['category' => 'report']) }}" class="rt-link inline-flex items-center gap-1 text-[10px]">Make a complaint <x-icon name="arrow-right" class="w-3 h-3" /></a></p>
    </x-panel>

    {{-- Suporte --}}
    <x-panel title="Support" icon="headphones">
        <x-card class="flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="flex-1">
                <p class="flex items-center gap-1 text-xs font-semibold"><x-icon name="ticket" class="w-3 h-3" />My Tickets</p>
                <p class="text-[10px] text-muted">View your support tickets or create a new one.@if ($openTickets) <strong>{{ $openTickets }} open.</strong>@endif</p>
            </div>
            <div class="flex gap-2 shrink-0">
                <x-button variant="success" size="sm" :href="route('account.tickets.create')" class="w-[120px]">Open Ticket</x-button>
                <x-button variant="secondary" size="sm" :href="route('support')" class="w-[120px]">Ver Tickets</x-button>
            </div>
        </x-card>
    </x-panel>

    {{-- Status da Conta --}}
    <x-panel title="Account Status" icon="crown">
        <div class="flex flex-col md:flex-row gap-4">
            <div class="flex flex-1 items-start gap-3">
                <div class="acc-badge {{ $vip['active'] ? 'acc-badge-vip' : 'acc-badge-free' }}"><x-icon name="crown" class="w-6 h-6" /></div>
                <div class="min-w-0">
                    @if ($vip['active'])
                        <p class="text-sm font-semibold text-success">VIP Account</p>
                        <p class="text-xs">
                            @if ($vip['ends_at']?->isFuture())
                                Your VIP Time Ends on {{ $dateFmt($vip['ends_at']) }}
                            @else
                                You got it. {{ $vip['days'] }} {{ $vip['days'] === 1 ? 'dia' : 'dias' }} de VIP.
                            @endif
                        </p>
                    @else
                        <p class="text-sm font-semibold text-danger">Free Account</p>
                        <p class="text-xs">
                            @if ($vip['ends_at'])
                                Your VIP time expired on {{ $dateFmt($vip['ends_at']) }}
                            @else
                                You don't have VIP time yet.
                            @endif
                        </p>
                        <p class="mt-1 text-xs">No active VIP time. Sign up to earn the benefits below, or redeem a game code if you have one.</p>
                    @endif
                    <p class="mt-1 flex items-center gap-1 text-[11px] text-muted"><x-coin />Coins: <strong><x-number :value="$account->totalCoins()" /></strong></p>
                </div>
            </div>
            <div class="flex flex-col gap-1.5 md:w-[158px] shrink-0">
                <x-button size="sm" icon="settings" :href="route('account.manage')">Manage Account</x-button>
                <x-button size="sm" icon="crown" href="{{ route('vip') }}">Buy VIP Time</x-button>
                <x-button size="sm" icon="coins" href="{{ route('shop') }}">Buy Coins</x-button>
                <x-button size="sm" variant="success" icon="gift" :href="route('account.game-code')">Usar Game Code</x-button>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3 border-t border-line pt-4">
            @foreach ([
                ['zap', 'from-orange-400 to-orange-600', 'Each defeated monster grants 10% experience bonus'],
                ['hourglass', 'from-blue-500 to-blue-700', 'Exercise weapons start automatically after the previous one is finished'],
                ['sparkles', 'from-fuchsia-500 to-purple-700', 'Receive all 7 blessings when purchasing from the Inquisition NPC'],
            ] as [$ico, $grad, $text])
                <x-card class="flex items-center gap-2 p-2">
                    <span class="grid size-8 shrink-0 place-items-center rounded bg-gradient-to-b {{ $grad }} text-white shadow"><x-icon :name="$ico" class="w-4 h-4" /></span>
                    <span class="text-[10px] leading-tight text-muted">{{ $text }}</span>
                </x-card>
            @endforeach
        </div>
        <p class="mt-3 text-center"><a href="{{ route('vip') }}" class="rt-link inline-flex items-center gap-1 text-[10px]">See all VIP benefits <x-icon name="arrow-right" class="w-3 h-3" /></a></p>
    </x-panel>

    {{-- Meus Personagens --}}
    @if ($guildInvites->isNotEmpty())
        <x-panel title="Guild Invitations" icon="mail">
            <x-alert error="guild" class="mb-3" />
            <div class="space-y-2">
                @foreach ($guildInvites as $invite)
                    <x-card compact class="flex flex-wrap items-center gap-2">
                        <p class="min-w-0 flex-1 text-xs"><strong>{{ $invite->player_name }}</strong> foi convidado para <a href="{{ route('guilds.show', $invite->guild_name) }}" class="rt-link font-semibold">{{ $invite->guild_name }}</a> <span class="text-[10px] text-muted">em <x-date :value="$invite->invited_at" format="date" /></span></p>
                        <div class="flex gap-1.5">
                            <form method="POST" action="{{ route('guilds.invites.accept', [$invite->guild_name, $invite->player_id]) }}">@csrf<x-button variant="success" size="sm">Aceitar</x-button></form>
                            <form method="POST" action="{{ route('guilds.invites.decline', [$invite->guild_name, $invite->player_id]) }}">@csrf<x-button variant="secondary" size="sm">Recusar</x-button></form>
                        </div>
                    </x-card>
                @endforeach
            </div>
            <p class="mt-2 text-[10px] text-muted">To accept, the character needs to be out of the game.</p>
        </x-panel>
    @endif

    <x-panel title="My Characters" icon="users">
        @if ($players->isEmpty())
            <x-card class="text-xs">You don't have characters yet. Use the "Create Character" button below.</x-card>
        @else
            {{-- Personagem que representa a conta no ranking de loyalty (o principal, que aparece primeiro no client) --}}
            @php($mainPlayer = $players->firstWhere('id', $mainId))
            <x-card class="mb-3">
                <div class="mb-2 flex items-center justify-between">
                    <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider" style="font-family:var(--font-medieval)"><x-icon name="award" class="w-3.5 h-3.5" />Ranking de Loyalty</p>
                    <p class="text-sm font-bold" style="font-family:var(--font-medieval)"><x-number :value="$loyalty" /> <span class="text-[9px] uppercase text-muted">pts</span></p>
                </div>
                <form method="POST" data-main-select data-url="{{ route('account.characters.main', '__ID__') }}" class="acc-main-select">
                    @csrf
                    <span class="min-w-0 flex-1">
                        @if ($mainPlayer)
                            <span class="flex items-center gap-1 text-xs font-semibold text-link">{{ $mainPlayer->name }} <x-icon name="lock" class="w-3 h-3 text-goldenrod" /></span>
                            <x-character.summary :vocation="$mainPlayer->vocation_name" :level="$mainPlayer->level" :world="$world" class="block text-[10px] text-muted" />
                        @else
                            <span class="text-xs text-muted">Choose the character that appears in the ranking</span>
                        @endif
                    </span>
                    <x-icon name="chevron-down" class="w-4 h-4 shrink-0" />
                    <select aria-label="Choose the character from the loyalty ranking" data-current="{{ $mainId }}">
                        @foreach ($players as $player)
                            <option value="{{ $player->id }}" @selected($player->id === $mainId)>{{ $player->name }} — {{ $player->vocation_name }} - Level {{ $player->level }} - on {{ $world }}</option>
                        @endforeach
                    </select>
                </form>
            </x-card>

            <div class="space-y-2">
                @foreach ($players as $player)
                    @php($option = $options[$player->id] ?? null)
                    <x-card compact class="flex items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold">
                                <x-character.link :name="$player->name" />
                                @if ($option?->main)<span class="ml-1 text-[10px] font-normal text-success">(primary)</span>@endif
                                @if ($option?->hidden)<span class="ml-1 text-[10px] font-normal text-muted">(oculto)</span>@endif
                                @if ($del = $deletions[$player->id] ?? null)<a href="{{ route('account.characters.delete', $player->id) }}" class="ml-1 text-[10px] font-semibold text-danger hover:underline">(exclusion in <x-date :value="$del->delete_at" format="date" />)</a>@endif
                                <x-online-dot :online="in_array($player->id, $online)" class="ml-1" />
                            </p>
                            <x-character.summary :vocation="$player->vocation_name" :level="$player->level" :world="$world" class="block text-[10px] text-muted" />
                        </div>
                        <div class="flex items-center gap-1 text-muted">
                            @if ($option?->main)
                                <span class="acc-action text-goldenrod" data-tooltip="Personagem do ranking de loyalty"><x-icon name="award" class="w-3.5 h-3.5" /></span>
                                <span class="h-4 w-px bg-line"></span>
                            @endif
                            <x-dropdown :label="'Actions of '.$player->name">
                                <x-dropdown.item :href="route('account.characters.edit', $player->id)" icon="square-pen">Edit Character</x-dropdown.item>
                                @unless ($option?->main)
                                    <x-dropdown.item :action="route('account.characters.main', $player->id)" icon="award">Usar no ranking de loyalty</x-dropdown.item>
                                @endunless
                                <x-dropdown.item :href="route('account.characters.delete', $player->id)" icon="trash-2" danger>Delete character</x-dropdown.item>
                            </x-dropdown>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif

        <div class="mt-3 flex justify-end border-t border-line pt-3">
            <x-button size="sm" icon="user-plus" :href="route('account.characters.create')">Create Character</x-button>
        </div>
    </x-panel>
@endsection
