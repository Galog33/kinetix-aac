@extends('layouts.app')

@section('title', __('Candidaturas —').' '.$guild->name)

@php
    $statusLabel = ['pending' => __('Pendente'), 'accepted' => __('Aceita'), 'rejected' => __('Recusada'), 'withdrawn' => __('Cancelada')];
@endphp

@section('content')
    <x-panel :title="__('Candidaturas — :guild', ['guild' => $guild->name])" icon="user-plus">
        <x-status />
        <x-alert error="application" class="mb-3" />
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <x-back-link :href="route('guilds.show', $guild->name)">{{ __('Voltar para a Guilda') }}</x-back-link>
            <div class="flex flex-wrap items-center gap-2">
                <x-badge :variant="$open ? 'success' : 'neutral'" soft :icon="$open ? 'check' : 'lock'">{{ $open ? __('Aceitando candidaturas') : __('Candidaturas fechadas') }}</x-badge>
                @if ($canManage)
                    <form method="POST" action="{{ route('guilds.applications.toggle', $guild->name) }}" data-confirm="{{ $open ? __('Fechar a guilda para candidaturas novas?') : __('Voltar a aceitar candidaturas?') }}">
                        @csrf
                        <x-button variant="secondary" size="sm" :icon="$open ? 'lock' : 'lock-open'">{{ $open ? __('Fechar') : __('Abrir') }}</x-button>
                    </form>
                @endif
            </div>
        </div>

        @if ($canManage)
            <p class="mb-2 text-xs font-semibold">{{ __('Candidaturas pendentes') }}</p>
            @forelse ($pending as $app)
                @php
                    $p = $players[$app->player_id] ?? null;
                @endphp
                <div class="mng-row mb-2">
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold">@if ($p)<x-character.link :name="$p->name" /> <span class="font-normal text-muted">· <x-character.summary :vocation="(int) $p->vocation" :level="$p->level" /></span>@else {{ __('Personagem removido') }} @endif</p>
                        @if ($app->message)<p class="mt-0.5 text-[11px] break-words">"{{ $app->message }}"</p>@endif
                        <p class="text-[10px] text-muted"><x-date :value="$app->created_at" format="relative" /></p>
                    </div>
                    <form method="POST" action="{{ route('guilds.applications.decide', [$guild->name, $app->id]) }}" class="flex gap-1.5">
                        @csrf
                        <x-button variant="success" size="sm" name="decision" value="accept">{{ __('Aceitar') }}</x-button>
                        <x-button variant="danger" size="sm" name="decision" value="reject">{{ __('Recusar') }}</x-button>
                    </form>
                </div>
            @empty
                <x-empty compact>{{ __('Nenhuma candidatura pendente.') }}</x-empty>
            @endforelse
            <p class="mt-2 text-[10px] text-muted">{{ __('Só dá para aceitar personagens que estão fora do jogo.') }}</p>
        @else
            <p class="mb-2 text-xs font-semibold">{{ __('Candidatar-se a') }} {{ $guild->name }}</p>
            @if (! $open)
                <x-alert type="info">{{ $guild->name }} {{ __('não está aceitando candidaturas agora. Tente mais tarde ou fale com a liderança.') }}</x-alert>
            @elseif ($characters->isEmpty())
                <x-alert type="warning">
                    <p class="font-semibold">{{ __('Você não tem personagens que possam se candidatar.') }}</p>
                    <p class="mt-1">{{ __('Para se candidatar, o personagem precisa:') }}</p>
                    <ul class="mt-1 list-disc pl-5">
                        <li>{{ __('ser desta conta e não estar em nenhuma guilda;') }}</li>
                        <li>{{ __('não ter outra candidatura pendente (uma por vez, em qualquer guilda);') }}</li>
                        <li>{{ __('não estar agendado para exclusão.') }}</li>
                    </ul>
                </x-alert>
            @else
                <form method="POST" action="{{ route('guilds.apply', $guild->name) }}" class="space-y-3">
                    @csrf
                    <x-form-select name="player" label="{{ __('Personagem') }}">
                        @foreach ($characters as $c)<option value="{{ $c->id }}" @selected((int) old('player') === $c->id)>{{ $c->name }} (level {{ $c->level }})</option>@endforeach
                    </x-form-select>
                    <x-textarea name="message" label="{{ __('Mensagem') }}" mark="optional" rows="3" maxlength="255" placeholder="{{ __('Conte um pouco sobre você para a liderança.') }}" />
                    <div class="flex justify-end"><x-button>{{ __('Enviar Candidatura') }}</x-button></div>
                </form>
            @endif
        @endif
    </x-panel>

    @if ($mine->isNotEmpty())
        <x-panel title="{{ __('Minhas Candidaturas') }}" icon="ticket">
            <x-table>
                <thead><tr><th>{{ __('Personagem') }}</th><th>{{ __('Enviada') }}</th><th>{{ __('Situação') }}</th><th></th></tr></thead>
                <tbody>
                    @foreach ($mine as $app)
                        <tr>
                            <td>{{ $players[$app->player_id]->name ?? '—' }}</td>
                            <td><x-date :value="$app->created_at" /></td>
                            <td>{{ $statusLabel[$app->status] ?? $app->status }}@if ($app->decided_by) <span class="text-muted">{{ __('por') }} {{ $app->decided_by }}</span>@endif</td>
                            <td class="text-right">
                                @if ($app->status === 'pending')
                                    <form method="POST" action="{{ route('guilds.applications.withdraw', [$guild->name, $app->id]) }}">@csrf<button class="rt-link text-[10px]">{{ __('Cancelar') }}</button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-panel>
    @endif
@endsection
