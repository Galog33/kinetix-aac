@extends('layouts.app')

@section('title', __('Gerenciar —').' '.$guild->name)

@php
    $levelBadge = [3 => ['gold', __('Líder')], 2 => ['info', __('Vice-líder')], 1 => ['neutral', __('Membro')]];
@endphp

@section('content')
    <x-panel :title="__('Gerenciar — :guild', ['guild' => $guild->name])" icon="settings">
        <x-status />
        <x-back-link :href="route('guilds.show', $guild->name)" class="mb-3">{{ __('Voltar para a Guilda') }}</x-back-link>
        <x-alert bag="member" class="mb-3" />

        <p class="mb-2 text-xs font-semibold">{{ __('Membros (') }}{{ $members->count() }})</p>
        <div class="space-y-2">
            @foreach ($members as $m)
                <x-card compact class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold">
                                <x-character.link :name="$m->name" />
                                <x-online-dot :online="$m->online" class="ml-1" />
                                @unless ($m->editable)<span class="ml-1 font-normal text-muted">· {{ $m->rank }}@if ($m->nick && ! $m->own) ({{ $m->nick }})@endif</span>@endunless
                            </p>
                            <x-character.summary :vocation="$m->vocation_name" :level="$m->level" class="block text-[10px] text-muted" />
                        </div>
                        @if ($m->editable)
                            <form method="POST" action="{{ route('guilds.members.destroy', [$guild->name, $m->id]) }}" data-confirm="{{ __('Expulsar :name da guilda?', ['name' => $m->name]) }}">
                                @csrf @method('DELETE')
                                <x-button variant="danger" size="sm" icon="user-x">{{ __('Expulsar') }}</x-button>
                            </form>
                        @endif
                    </div>

                    @if ($m->editable || $m->own)
                        <form method="POST" action="{{ route('guilds.members.update', [$guild->name, $m->id]) }}" class="flex items-center gap-2">
                            @csrf @method('PUT')
                            @if ($m->editable)
                                <div class="min-w-0 flex-1"><x-form-select name="rank" :id="'rank-'.$m->id" :options="$m->rankOptions->all()" :selected="$m->rank_id" :aria-label="__('Rank de :name', ['name' => $m->name])" /></div>
                            @endif
                            <div class="min-w-0 flex-1"><x-field name="nick" :id="'nick-'.$m->id" :value="$m->nick" maxlength="{{ $nickMax }}" placeholder="{{ __('Título') }}" :aria-label="__('Título de :name', ['name' => $m->name])" /></div>
                            <x-button size="sm" icon="save">{{ __('Salvar') }}</x-button>
                        </form>
                    @endif
                </x-card>
            @endforeach
        </div>
        <p class="mt-2 text-[10px] text-muted">{{ __('Mudanças em personagens online valem no próximo login deles. O título de cada personagem também pode ser mudado pelo dono na página da guilda.') }}</p>
    </x-panel>

    @if ($profileLocked)
        <x-alert type="warning" icon="lock" title="{{ __('Perfil travado pela equipe') }}">
            {{ __('A descrição, a mensagem do dia e o logo não podem ser mudados agora.') }}{{ $profile->locked_reason ? ' '.__('Motivo:').' '.$profile->locked_reason : '' }}
            {{ __('Se achar que é um engano, abra um ticket no suporte.') }}
        </x-alert>
    @endif

    @if ($canProfile)
        <x-panel title="{{ __('Perfil da Guilda') }}" icon="image">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                <x-guild.logo :name="$guild->name" :src="$logo" size="gd-logo-lg" />
                <div class="min-w-0 flex-1 space-y-2">
                    <form method="POST" action="{{ route('guilds.logo.store', $guild->name) }}" enctype="multipart/form-data" class="flex flex-col gap-2 sm:flex-row sm:items-start">
                        @csrf
                        <x-file-input name="logo" class="min-w-0 flex-1" accept="image/png,image/jpeg,image/gif" :max-kb="$logoMaxKb" :button="__('Escolher imagem')" icon="image" required aria-label="{{ __('Arquivo do logo') }}" :hint="__('PNG, JPG ou GIF até :size KB. Vira 64×64 px (GIF animado fica parado).', ['size' => $logoMaxKb])" />
                        <x-button size="sm" icon="upload">{{ __('Enviar Logo') }}</x-button>
                    </form>
                    @if ($logo)
                        <form method="POST" action="{{ route('guilds.logo.destroy', $guild->name) }}" data-confirm="{{ __('Remover o logo e voltar ao escudo padrão?') }}">
                            @csrf @method('DELETE')
                            <x-button variant="secondary" size="sm" icon="trash-2">{{ __('Remover Logo') }}</x-button>
                        </form>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('guilds.profile.update', $guild->name) }}" class="mt-4 space-y-3 border-t border-line pt-4">
                @csrf @method('PUT')
                <x-field name="motd" label="{{ __('Mensagem do dia') }}" :value="$guild->motd" maxlength="{{ $motdMax }}" mark="optional" hint="{{ __('Frase curta mostrada entre aspas no topo da página da guilda.') }}" />
                <x-textarea name="description" label="{{ __('Descrição') }}" :value="$profile->description" rows="6" maxlength="{{ $descriptionMax }}" mark="optional" :hint="__('Até :max caracteres. Aparece na página da guilda e, resumida, na lista de guildas.', ['max' => $descriptionMax])" />
                <div class="flex justify-end"><x-button size="sm" icon="save">{{ __('Salvar Perfil') }}</x-button></div>
            </form>
        </x-panel>
    @endif

    @if ($canRanks)
        <x-panel :title="__('Ranks')" icon="list-ordered">
            <x-alert bag="ranks" class="mb-3" />

            <form method="POST" action="{{ route('guilds.ranks.update', $guild->name) }}" id="ranks-form">
                @csrf @method('PUT')
                <x-table>
                    <thead><tr><th>{{ __('Nome') }}</th><th>{{ __('Poder') }}</th><th class="text-center">{{ __('Membros') }}</th><th class="text-right">{{ __('Ações') }}</th></tr></thead>
                    <tbody>
                        @foreach ($ranks as $rank)
                            <tr>
                                <td><x-field :name="'names['.$rank->id.']'" :id="'rank-name-'.$rank->id" :value="$rank->name" maxlength="{{ $rankNameMax }}" required :aria-label="__('Nome do rank :name', ['name' => $rank->name])" /></td>
                                <td><x-badge :variant="$levelBadge[$rank->level][0]" soft>{{ $levelBadge[$rank->level][1] }}</x-badge></td>
                                <td class="text-center">{{ $rank->members }}</td>
                                <td class="text-right">
                                    @if (! $rank->original && $rank->members === 0)
                                        <x-button variant="danger" size="sm" icon="trash-2" form="rank-delete-{{ $rank->id }}">{{ __('Apagar') }}</x-button>
                                    @elseif (! $rank->original)
                                        <span class="text-[10px] text-muted">{{ __('Tem membros') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
                <div class="mt-3 flex justify-end"><x-button size="sm" icon="save">{{ __('Salvar Nomes') }}</x-button></div>
            </form>
            @foreach ($ranks->where('original', false) as $rank)
                <form method="POST" action="{{ route('guilds.ranks.destroy', [$guild->name, $rank->id]) }}" id="rank-delete-{{ $rank->id }}" data-confirm="{{ __('Apagar o rank :name?', ['name' => $rank->name]) }}">@csrf @method('DELETE')</form>
            @endforeach

            <x-card class="mt-4">
                <p class="mb-2 text-xs font-semibold">{{ __('Novo rank (') }}{{ $ranks->count() }}/{{ $maxRanks }})</p>
                <form method="POST" action="{{ route('guilds.ranks.store', $guild->name) }}" class="grid grid-cols-1 sm:grid-cols-[1fr_12rem_auto] gap-3 sm:items-end">
                    @csrf
                    <x-field name="rank_name" label="{{ __('Nome') }}" maxlength="{{ $rankNameMax }}" required />
                    <x-form-select name="rank_level" label="{{ __('Poder') }}" :options="[2 => __('Vice-líder'), 1 => __('Membro')]" :selected="1" />
                    <x-button icon="plus" :disabled="$ranks->count() >= $maxRanks">{{ __('Criar Rank') }}</x-button>
                </form>
            </x-card>
            <p class="mt-2 text-[10px] text-muted">{{ __('Vice-líderes convidam, aceitam candidaturas e gerenciam membros. Os 3 ranks originais não podem ser apagados. O jogo mostra nomes novos depois que todos os membros saírem do jogo.') }}</p>
        </x-panel>
    @endif

    @if ($canLeadership)
        <x-panel title="{{ __('Liderança') }}" icon="crown">
            <x-alert bag="leadership" class="mb-3" />

            <x-card title="{{ __('Passar liderança') }}">
                @if (empty($heirs))
                    <p class="text-xs text-muted">{{ __('A liderança só passa para um vice-líder. Promova um membro a vice na lista de membros acima.') }}</p>
                @else
                    <form method="POST" action="{{ route('guilds.leader.transfer', $guild->name) }}" class="space-y-3" data-confirm="{{ __('Passar a liderança? Você vira vice-líder e só o novo líder pode devolver.') }}">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-form-select name="player" label="{{ __('Novo líder') }}" icon="crown" :options="$heirs" />
                            <x-field name="password" id="leader-password" type="password" label="{{ __('Senha da conta') }}" icon="lock" autocomplete="current-password" required />
                        </div>
                        <div class="flex justify-end"><x-button icon="crown">{{ __('Passar Liderança') }}</x-button></div>
                    </form>
                @endif
            </x-card>

            <x-card title="{{ __('Dissolver guilda') }}" class="mt-3">
                <form method="POST" action="{{ route('guilds.destroy', $guild->name) }}" class="space-y-3" data-confirm="{{ __('Dissolver :name? Todos saem da guilda e isso não pode ser desfeito.', ['name' => $guild->name]) }}" data-confirm-type="{{ $guild->name }}">
                    @csrf
                    @method('DELETE')
                    <x-alert type="warning">
                        {{ __('A guilda é apagada de vez: todos os membros saem e os ranks e convites somem.') }}
                        @if ($balance > 0){{ __('O saldo do banco da guilda') }} (<x-gold :value="$balance" />) {{ __('é perdido.') }}@endif
                        {{ __('Não dá para dissolver com guerra ativa ou convite de guerra pendente, nem com membros online.') }}
                    </x-alert>
                    <x-field name="password" id="dissolve-password" type="password" label="{{ __('Senha da conta') }}" icon="lock" autocomplete="current-password" required />
                    <div class="flex justify-end"><x-button variant="danger" icon="trash-2">{{ __('Dissolver Guilda') }}</x-button></div>
                </form>
            </x-card>
        </x-panel>
    @endif
@endsection
