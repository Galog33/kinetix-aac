@extends('layouts.app')

@section('title', $character ? $character->name : __('Personagens'))

@section('content')
    <x-panel title="{{ __('Buscar Personagem') }}" icon="search">
        <x-search-bar :action="route('characters')" name="name" :value="$name" placeholder="{{ __('Nome do personagem') }}" :button="__('Buscar')" :maxlength="30" input-class="min-w-0 flex-1" class="flex-nowrap" />
    </x-panel>

    @if ($name !== '' && ! $character)
        <x-panel title="{{ __('Informações do Personagem') }}" icon="user">
            <p class="py-4 text-center text-xs">{{ __('O personagem') }} <strong>{{ $name }}</strong> {{ __('não existe.') }}</p>
        </x-panel>
    @elseif ($character)
        <x-panel title="{{ __('Informações do Personagem') }}" icon="user">
            <x-table variant="info">
                <tbody>
                    <tr><th>{{ __('Nome:') }}</th><td>{{ $character->name }}</td></tr>
                    @if ($formerNames->isNotEmpty())<tr><th>{{ __('Nomes antigos:') }}</th><td>{{ $formerNames->implode(', ') }}</td></tr>@endif
                    @if ($title)<tr><th>{{ __('Título:') }}</th><td>{{ $title }}</td></tr>@endif
                    <tr><th>{{ __('Sexo:') }}</th><td>{{ (int) $character->sex === 0 ? 'Female' : 'Male' }}</td></tr>
                    <tr><th>{{ __('Vocação:') }}</th><td>{{ $character->vocation_name }}</td></tr>
                    <tr><th>{{ __('Nível:') }}</th><td class="font-bold">{{ $character->level }}</td></tr>
                    <tr><th>{{ __('Mundo:') }}</th><td>{{ $gameWorld->name }}</td></tr>
                    @if ($town)<tr><th>{{ __('Residência:') }}</th><td>{{ $town }}</td></tr>@endif
                    @if ($house)<tr><th>{{ __('Casa:') }}</th><td>{{ $house }}</td></tr>@endif
                    @if ($guild)
                        <tr><th>{{ __('Guilda:') }}</th><td>{{ $guild->rank }} {{ __('da') }} <a href="{{ route('guilds', ['name' => $guild->guild]) }}" class="rt-link">{{ $guild->guild }}</a>@if ($guild->nick) ({{ $guild->nick }})@endif</td></tr>
                    @endif
                    <tr><th>{{ __('Último Login:') }}</th><td>{{ $character->lastlogin ? $date($character->lastlogin) : __('Nunca entrou') }}</td></tr>
                    @if (trim($character->comment) !== '')<tr><th>{{ __('Comentário:') }}</th><td class="whitespace-pre-line break-words">{{ $character->comment }}</td></tr>@endif
                    <tr><th>{{ __('Status da Conta:') }}</th><td>@if ($vip)<span class="font-semibold text-success">{{ __('Conta VIP') }}</span>@else {{ __('Conta Gratuita') }} @endif</td></tr>
                </tbody>
            </x-table>
        </x-panel>

        @if ($deaths->isNotEmpty())
            <x-panel title="{{ __('Mortes do Personagem') }}" icon="skull">
                <x-table>
                    <thead><tr><th class="w-44">{{ __('Data') }}</th><th>{{ __('Descrição') }}</th></tr></thead>
                    <tbody>
                        @foreach ($deaths as $d)
                            <tr>
                                <td class="whitespace-nowrap text-muted">{{ $date($d->time) }}</td>
                                <td>
                                    {{ __('Morto no level') }} <strong>{{ $d->level }}</strong>@if ($d->killed_by !== '') {{ __('por') }}
                                    @if ($d->is_player)<x-character.link :name="$d->killed_by" />@else{{ $d->killed_by }}@endif
                                    @endif
                                    @if ($d->mostdamage_by && $d->mostdamage_by !== $d->killed_by)
                                        {{ __('(maior dano por') }} @if ($d->mostdamage_is_player)<x-character.link :name="$d->mostdamage_by" />@else{{ $d->mostdamage_by }}@endif)
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </x-panel>
        @endif

        @if ($displayedAchievements)
            <x-panel title="{{ __('Conquistas Exibidas') }}" icon="trophy">
                <div class="space-y-2">
                    @foreach ($displayedAchievements as $achievement)
                        <x-card compact class="flex items-start gap-2">
                            <span class="flex shrink-0 pt-0.5" title="{{ __('Grau :achievement', ['achievement' => $achievement['grade']]) }}">
                                @for ($i = 0; $i < $achievement['grade']; $i++)<x-icon name="star" class="w-4 h-4 fill-current text-coin" />@endfor
                            </span>
                            <span class="text-xs">
                                <strong class="block">{{ $achievement['name'] }}</strong>
                                @if ($achievement['description'])<span class="text-muted">{{ $achievement['description'] }}</span>@endif
                            </span>
                        </x-card>
                    @endforeach
                </div>
            </x-panel>
        @endif

        @if ($accountBadges && ! $hideAccount)
            <x-panel title="{{ __('Badges da Conta') }}" icon="award">
                <x-card compact class="flex flex-wrap justify-center gap-1.5">
                    @foreach ($accountBadges as [$badgeName, , , $badgeHint])
                        <x-badge variant="gold" soft pill icon="award" title="{{ $badgeHint }}">{{ $badgeName }}</x-badge>
                    @endforeach
                </x-card>
            </x-panel>
        @endif

        @if ($account && ! $hideAccount)
            <x-panel title="{{ __('Informações da Conta') }}" icon="user">
                <x-table variant="info">
                    <tbody>
                        @if ($loyaltyTitle)<tr><th>{{ __('Título de Lealdade:') }}</th><td>{{ $loyaltyTitle }}</td></tr>@endif
                        <tr><th>{{ __('Pontos de Conquista:') }}</th><td><x-number :value="$achievementPoints" /></td></tr>
                        <tr><th>{{ __('Criado em:') }}</th><td>{{ $account->creation ? $date($account->creation) : '—' }}</td></tr>
                    </tbody>
                </x-table>
            </x-panel>
        @endif

        @unless ($hideAccount)
        <x-panel title="{{ __('Personagens nesta Conta') }}" icon="users">
            <x-table scroll>
                    <thead><tr><th>{{ __('Nome') }}</th><th>{{ __('Vocação') }}</th><th class="text-center">{{ __('Nível') }}</th><th>{{ __('Mundo') }}</th><th class="w-14"></th></tr></thead>
                    <tbody>
                        @foreach ($others as $p)
                            @php
                                $current = $p->id === $character->id;
                            @endphp
                            <tr>
                                <td>
                                    @if ($current)
                                        <span class="font-bold">{{ $p->name }}</span>
                                    @else
                                        <x-character.link :name="$p->name" />
                                    @endif
                                    <x-online-dot :online="in_array($p->id, $online, true)" class="ml-1" />
                                </td>
                                <td>{{ $p->vocation === 0 ? 'None' : $p->vocation_name }}</td>
                                <td class="text-center">{{ $p->level }}</td>
                                <td>{{ $gameWorld->name }}</td>
                                <td class="text-center">
                                    @if ($current)
                                        <span class="text-[10px] italic text-muted">{{ __('vendo') }}</span>
                                    @else
                                        <a href="{{ route('characters', ['name' => $p->name]) }}" class="chr-view">{{ __('Ver') }}</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        </x-panel>
        @endunless
    @endif
@endsection
