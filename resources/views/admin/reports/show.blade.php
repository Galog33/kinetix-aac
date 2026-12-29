@extends('layouts.admin')

@section('title', __('Denúncias:').' '.$name)

@php($fmt = fn ($date) => $date ? $date->format('d/m/Y H:i') : '—')

@section('header')
    <x-admin.page-header :title="$name" :crumbs="[__('Suporte') => null, __('Fila de denúncias') => route('admin.reports')]"
        :description="__(':tickets denúncia(s) em aberto de :reporters :reporters2.', ['tickets' => $tickets->count(), 'reporters' => $reporters->count(), 'reporters2' => $reporters->count() === 1 ? __('pessoa') : __('pessoas')])">
        <x-slot:badges>
            @if (! $player)<x-badge variant="neutral" soft>{{ __('Personagem não existe mais') }}</x-badge>@endif
            @if ($player?->online)<x-badge variant="success" soft icon="wifi">Online</x-badge>@endif
            @if ($punishments['ban'] ?? null)<x-badge variant="danger" icon="gavel">{{ __('Conta banida') }}</x-badge>@endif
            @if ($namelocked)<x-badge variant="warning" icon="pencil-off">{{ __('Nome bloqueado') }}</x-badge>@endif
        </x-slot:badges>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[3fr_2fr]">
        <x-admin.card title="{{ __('Denúncias em aberto') }}" icon="flag" flush class="self-start">
            <ul class="divide-y divide-line">
                @foreach ($tickets as $ticket)
                    <li class="p-3">
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                            <strong>{{ $ticket->character_name ?: ($reporters[$ticket->account_id] ?? __('Conta #').$ticket->account_id) }}</strong>
                            <x-badge variant="warning" soft>{{ $violations[data_get($ticket->details, 'violation')] ?? __('Outra violação') }}</x-badge>
                            @if ($reason = data_get($ticket->details, 'game_reason'))<span class="text-muted">“{{ $reason }}”</span>@endif
                            <span class="ml-auto text-muted">{{ $fmt($ticket->created_at) }} ·
                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="rt-link">ticket #{{ $ticket->id }}</a>
                            </span>
                        </div>
                        @if ($first = $ticket->messages->first())
                            <p class="mt-1.5 whitespace-pre-line text-[12px]">{{ str($first->body)->limit(600) }}</p>
                        @endif
                        @if ($ticket->messages->count() > 1)
                            <p class="mt-1 text-[10px] text-muted">+{{ $ticket->messages->count() - 1 }} {{ __('mensagem(ns) na conversa') }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-admin.card>

        <div class="space-y-4">
            <x-admin.card :title="__('Denunciado')" icon="user-round" flush>
                @if (! $player)
                    <x-admin.empty icon="user-x">{{ __('Nenhum personagem com esse nome hoje: pode ter trocado de nome ou sido excluído.') }}</x-admin.empty>
                @else
                    <x-table variant="info">
                        <tr><th>{{ __('Conta') }}</th><td>
                            @can('players.view')
                                <a href="{{ route('admin.players.show', $player->account_id) }}" class="rt-link font-semibold">{{ __('Ver ficha da conta') }}</a>
                            @else
                                #{{ $player->account_id }}
                            @endcan
                        </td></tr>
                        <tr><th>{{ __('Nível') }}</th><td>{{ $player->level }}</td></tr>
                        <tr><th>{{ __('Outros personagens') }}</th><td class="whitespace-normal">{{ $characters->where('id', '!=', $player->id)->pluck('name')->implode(', ') ?: '—' }}</td></tr>
                        <tr><th>{{ __('Denúncias encerradas') }}</th><td>{{ $closed->count() }}</td></tr>
                    </x-table>
                    <x-admin.account-context :context="$context" class="p-3"
                        :href="auth()->user()->can('players.view') ? route('admin.players.show', $player->account_id) : null" />
                    @if ($punishments['history']->isNotEmpty())
                        <x-table>
                            <thead><tr><th>{{ __('Banimento anterior') }}</th><th>{{ __('Em') }}</th></tr></thead>
                            <tbody>
                                @foreach ($punishments['history']->take(5) as $b)
                                    <tr><td class="whitespace-normal text-[11px]">{{ $b->reason }}</td><td class="whitespace-nowrap text-[11px]"><x-date :value="$b->banned_at" format="date" /></td></tr>
                                @endforeach
                            </tbody>
                        </x-table>
                    @endif
                @endif
            </x-admin.card>

            @if ($player)
                @can('players.ban')
                    <x-admin.card :title="__('Punir')" icon="gavel">
                        <div class="flex flex-wrap gap-1.5">
                            @unless ($punishments['ban'])
                                <x-button variant="danger" size="sm" icon="gavel"
                                    :href="route('admin.players.show', ['account' => $player->account_id, 'tab' => 'security', 'reason' => $banReason, 'ticket' => $tickets->first()->id]).'#banir'">{{ __('Banir conta') }}</x-button>
                            @endunless
                            <x-button variant="secondary" size="sm" icon="pencil-line"
                                :href="route('admin.players.show', ['account' => $player->account_id, 'tab' => 'requirements', 'type' => 'rename_character', 'player' => $player->id, 'ticket' => $tickets->first()->id])">{{ __('Pedir troca de nome') }}</x-button>
                            <x-button variant="secondary" size="sm" icon="triangle-alert"
                                :href="route('admin.players.show', ['account' => $player->account_id, 'tab' => 'requirements', 'type' => 'acknowledge_warning', 'ticket' => $tickets->first()->id])">{{ __('Advertir') }}</x-button>
                        </div>
                        <p class="mt-2 text-[11px] text-muted">{{ __('Aplique a punição e depois volte aqui para encerrar o caso.') }}</p>
                    </x-admin.card>
                @endcan
            @endif

            <x-admin.card :title="__('Encerrar o caso')" icon="check-check">
                <form method="POST" action="{{ route('admin.reports.resolve') }}" class="space-y-3"
                    data-confirm="{{ __('Responder e fechar as :tickets denúncia(s) de :name?', ['tickets' => $tickets->count(), 'name' => $name]) }}">
                    @csrf
                    <input type="hidden" name="name" value="{{ $name }}">
                    <div class="grid gap-2">
                        @foreach ($outcomes as $key => [$label, $text])
                            <x-form.choice name="outcome" :value="$key" :title="$label" :description="str_replace(':name', $name, $text)"
                                :icon="$key === 'punished' ? 'gavel' : 'circle-check'" :checked="$key === 'punished'" />
                        @endforeach
                    </div>
                    <x-form.error name="outcome" />
                    <x-textarea name="message" label="{{ __('Outra resposta') }}" mark="optional" rows="3" maxlength="2000"
                        hint="{{ __('Em branco, cada pessoa recebe o texto do desfecho escolhido.') }}" />
                    <x-button variant="success" icon="check-check" block>{{ __('Responder e fechar') }} {{ $tickets->count() }} {{ __('denúncia(s)') }}</x-button>
                </form>
            </x-admin.card>
        </div>
    </div>
@endsection
