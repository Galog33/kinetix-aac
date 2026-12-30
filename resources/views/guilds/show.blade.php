@extends('layouts.app')

@section('title', $guild->name)

@section('content')
    <x-panel :title="$guild->name" icon="shield">
        <x-status />
        <x-alert error="guild" class="mb-3" />
        <x-alert bag="member" class="mb-3" />
        <div class="mb-3 flex flex-wrap gap-2">
            <x-back-link :href="route('guilds')">{{ __('Voltar para Guildas') }}</x-back-link>
            <x-button variant="secondary" size="sm" icon="swords" :href="route('guilds.wars', $guild->name)">{{ __('Guerras') }}{{ $activeWars ? " ({$activeWars})" : '' }}</x-button>
            @if (! $readOnly && auth()->check())<x-button variant="secondary" size="sm" icon="user-plus" :href="route('guilds.applications', $guild->name)">{{ __('Candidaturas') }}</x-button>@endif
            @if ($canViewEvents)<x-button variant="secondary" size="sm" icon="scroll-text" :href="route('guilds.events', $guild->name)">{{ __('Registro') }}</x-button>@endif
            @if ($canManage)<x-button size="sm" icon="settings" :href="route('guilds.manage', $guild->name)">{{ __('Gerenciar') }}</x-button>@endif
        </div>

        @if ($readOnly)
            @if (! $leader)
                <x-alert type="warning" class="mb-3">{{ __('A guilda está sem líder. Os vice-líderes estão elegendo um deles.') }} @if ($guild->ends_at){{ __('Prazo:') }} <x-date :value="(int) $guild->ends_at" />.@endif</x-alert>
            @elseif ($guild->ends_at)
                <x-alert type="warning" class="mb-3">{{ $guild->is_active ? __('Falta líder ou vice-líder com Premium. Se ninguém for posto no lugar, a guilda acaba em') : __('Guilda em formação: ela ainda junta os vice-líderes. Se não conseguir, acaba em') }} <x-date :value="(int) $guild->ends_at" />.</x-alert>
            @endif
        @endif

        <div class="flex flex-col sm:flex-row gap-4">
            <x-guild.logo :name="$guild->name" :src="$logo" :emblem="$guild->emblem ?? 0" size="gd-logo-lg" />
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold">{{ $guild->name }}</h3>
                <p class="text-[11px] text-muted">{{ __('Mundo:') }} {{ $gameWorld->name }} | {{ __('Fundada em:') }} {{ $founded }}</p>
                @if ($readOnly && $guild->applications_open)<p class="mt-1"><x-badge variant="success" soft icon="door-open">{{ __('Aceitando candidaturas') }}</x-badge></p>@endif
                @if ($motd !== '')<p class="mt-2 text-xs italic">"{{ $motd }}"</p>@endif
            </div>
        </div>

        <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2">
            <x-stat label="{{ __('Membros') }}">{{ $members->count() }}</x-stat>
            <x-stat :label="__('Guild Hall')">{{ $hall ?? __('Nenhuma') }}</x-stat>
            <x-stat label="{{ __('Líder') }}">@if ($leader)<x-character.link :name="$leader->name" />@else — @endif</x-stat>
        </div>

        @if ($description)
            <x-card class="mt-3">
                <p class="mb-1 text-[10px] text-muted">{{ __('Descrição') }}</p>
                <p class="whitespace-pre-line break-words text-xs">{{ $description }}</p>
            </x-card>
        @endif
        @if ($readOnly)<x-guild.in-game class="mt-3" />@endif
    </x-panel>

    @if ($calendar->isNotEmpty())
        <x-panel :title="__('Eventos da Guilda')" icon="calendar">
            <div class="space-y-2">
                @foreach ($calendar as $event)
                    <x-card>
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="min-w-0 break-words text-xs font-bold">{{ $event->title }}</h4>
                            @if (! $event->is_public)<x-badge variant="neutral" soft icon="lock">{{ __('Só membros') }}</x-badge>@endif
                            @if ($event->starts_at <= now()->timestamp)<x-badge variant="success" soft>{{ __('Já começou') }}</x-badge>@endif
                        </div>
                        <p class="mt-0.5 text-[11px] text-muted"><x-date :value="(int) $event->starts_at" />@if ($event->announced_by !== '') | {{ __('Anunciado por') }} <x-character.link :name="$event->announced_by" />@endif</p>
                        @if ($event->text !== '')<p class="mt-1 whitespace-pre-line break-words text-xs">{{ $event->text }}</p>@endif
                    </x-card>
                @endforeach
            </div>
        </x-panel>
    @endif

    <x-panel :title="__('Membros da Guilda (:count)', ['count' => $members->count()])" icon="users" class="gd-members">
        <div class="mb-2 flex justify-end">
            <x-checkbox name="hide_offline" class="gd-hide-offline">{{ __('Ocultar offline') }}</x-checkbox>
        </div>
        <x-table scroll class="min-w-max">
                <thead><tr><th>Rank</th><th>{{ __('Nome e Título') }}</th><th>{{ __('Vocação') }}</th><th class="text-center">{{ __('Nível') }}</th><th>{{ __('Entrou em') }}</th><th class="text-right">Status</th></tr></thead>
                <tbody>
                    @php
                        $lastRank = null;
                    @endphp
                    @foreach ($members as $m)
                        <tr @class(['gd-offline' => ! $m->online])>
                            <td class="font-semibold">{{ $m->rank !== $lastRank ? $m->rank : '' }}</td>
                            <td><x-character.link :name="$m->name" />@if ($m->nick)<span class="text-muted"> ({{ $m->nick }})</span>@endif</td>
                            <td>{{ $m->vocation_name }}</td>
                            <td class="text-center">{{ $m->level }}</td>
                            <td><x-date :value="$m->joined_at" format="date" empty="—" /></td>
                            <td class="text-right"><x-online-dot :online="$m->online" label /></td>
                        </tr>
                        @php
                            $lastRank = $m->rank;
                        @endphp
                    @endforeach
                </tbody>
            </x-table>

        @if ($ownMembers->isNotEmpty())
            <div class="mt-3 space-y-2 border-t border-line pt-3">
                <p class="text-xs font-semibold">{{ __('Seus personagens nesta guilda') }}</p>
                @foreach ($ownMembers as $m)
                    <x-card compact class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <p class="text-xs sm:w-44"><strong>{{ $m->name }}</strong> <span class="text-muted">({{ $m->rank }})</span></p>
                        <form method="POST" action="{{ route('guilds.members.update', [$guild->name, $m->id]) }}" class="flex flex-1 flex-wrap items-center gap-2">
                            @csrf @method('PUT')
                            <div class="w-40"><x-field name="nick" :id="'own-nick-'.$m->id" :value="$m->nick" maxlength="{{ $nickMax }}" placeholder="{{ __('Título') }}" :aria-label="__('Título de :name', ['name' => $m->name])" /></div>
                            <x-button variant="secondary" size="sm" icon="save">{{ __('Salvar Título') }}</x-button>
                        </form>
                        @if ($m->rank_level < 3)
                            <form method="POST" action="{{ route('guilds.leave', $guild->name) }}" data-confirm="{{ __('Tirar :name da guilda :name2?', ['name' => $m->name, 'name2' => $guild->name]) }}">
                                @csrf
                                <input type="hidden" name="player" value="{{ $m->id }}">
                                <x-button variant="danger" size="sm" icon="log-out">{{ __('Sair da Guilda') }}</x-button>
                            </form>
                        @endif
                    </x-card>
                @endforeach
            </div>
        @endif
    </x-panel>

    @if ($canInvite || $invites->isNotEmpty())
        <x-panel :title="__('Convidados (:count)', ['count' => $invites->count()])" icon="mail">
            @if ($canInvite)
                <form method="POST" action="{{ route('guilds.invites.store', $guild->name) }}" class="mb-3 flex flex-col sm:flex-row sm:items-start gap-2">
                    @csrf
                    <div class="flex-1"><x-field name="character_name" placeholder="{{ __('Nome do personagem') }}" maxlength="30" required aria-label="{{ __('Nome do personagem a convidar') }}" /></div>
                    <x-button icon="user-plus">{{ __('Convidar') }}</x-button>
                </form>
            @endif

            @if ($invites->isEmpty())
                <x-empty compact>{{ __('Nenhum convite pendente.') }}</x-empty>
            @else
                <x-table>
                    <thead><tr><th>{{ __('Personagem') }}</th><th>{{ __('Convidado em') }}</th>@unless ($readOnly)<th class="text-right">{{ __('Ações') }}</th>@endunless</tr></thead>
                    <tbody>
                        @foreach ($invites as $invite)
                            <tr>
                                <td><x-character.link :name="$invite->name" /> <span class="text-muted">· <x-character.summary :level="$invite->level" /></span></td>
                                <td><x-date :value="$invite->invited_at" format="date" /></td>
                                @unless ($readOnly)<td class="text-right">
                                    <div class="flex justify-end gap-1.5">
                                        @if ($accountId && (int) $invite->account_id === (int) $accountId)
                                            <form method="POST" action="{{ route('guilds.invites.accept', [$guild->name, $invite->id]) }}">@csrf<x-button variant="success" size="sm">{{ __('Aceitar') }}</x-button></form>
                                            <form method="POST" action="{{ route('guilds.invites.decline', [$guild->name, $invite->id]) }}">@csrf<x-button variant="secondary" size="sm">{{ __('Recusar') }}</x-button></form>
                                        @elseif ($canInvite)
                                            <form method="POST" action="{{ route('guilds.invites.destroy', [$guild->name, $invite->id]) }}" data-confirm="{{ __('Cancelar o convite de :name?', ['name' => $invite->name]) }}">@csrf @method('DELETE')<x-button variant="danger" size="sm">{{ __('Cancelar') }}</x-button></form>
                                        @endif
                                    </div>
                                </td>@endunless
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
                @if (! $readOnly && $invites->contains(fn ($i) => (int) $i->account_id === (int) $accountId))
                    <p class="mt-2 text-[10px] text-muted">{{ __('Para aceitar, o personagem precisa estar fora do jogo.') }}</p>
                @endif
            @endif
        </x-panel>
    @endif
@endsection
