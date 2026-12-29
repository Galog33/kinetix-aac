@extends('layouts.app')

@section('title', $a->name.' - Char Bazaar')

@php
    $date = fn ($d) => $d->translatedFormat('d \d\e M. \d\e Y, H:i');
    $statusVariant = match (true) {
        $a->open => 'success',
        in_array((int) $a->status, [4, 5], true) => 'danger',
        (int) $a->status === 3 => 'info',
        default => 'warning',
    };
    $statusIcon = match (true) {
        $a->open => 'gavel',
        in_array((int) $a->status, [2, 3], true) => 'trophy',
        in_array((int) $a->status, [4, 5], true) => 'circle-x',
        default => 'clock',
    };
    $tabs = \App\Support\BazaarCharacterDetails::TABS;
    $url = route('bazaar.show', $a->id);
@endphp

@section('content')
    <x-panel title="{{ __('Detalhes do Leilão') }}" icon="gavel">
        <x-status />
        <a href="{{ route('bazaar') }}" class="mb-3 inline-flex items-center gap-1 text-[11px] rt-link"><x-icon name="arrow-left" class="w-3 h-3" />{{ __('Voltar aos Leilões') }}</a>

        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-semibold uppercase tracking-[.12em] text-muted">{{ __('Detalhes do Leilão · #') }}{{ $a->id }}</p>
                <h1 class="text-[26px] font-bold leading-tight"><x-character.link :name="$a->name" /></h1>
                <p class="text-xs text-muted">{{ __('Nível:') }} {{ $a->level }} {{ __('| Vocação:') }} {{ $a->vocation_name }} | {{ $a->sex_name }} {{ __('| Mundo:') }} {{ $gameWorld->name }}</p>
            </div>
            <div @class(['bz-status', 'text-success' => $statusVariant === 'success', 'text-danger' => $statusVariant === 'danger'])>
                <span class="block text-[9px] font-semibold uppercase tracking-[.12em] text-muted">Status</span>
                <span class="inline-flex items-center gap-1.5 text-[17px] font-semibold"><x-icon :name="$statusIcon" class="w-4 h-4" />{{ $a->open ? __('Ativo') : $a->status_label }}</span>
            </div>
        </div>

        <x-alert error="amount" icon="triangle-alert" class="mt-4" />

        <div class="bz-hero-box mt-4">
            <div class="flex flex-wrap items-center gap-4">
                <div class="bz-portrait">
                    @if ($isNew)<x-badge class="absolute left-1 top-1">{{ __('Novo') }}</x-badge>@endif
                    <x-icon name="user" class="w-8 h-8 text-muted" />
                </div>
                <div class="min-w-[13rem] flex-1 text-xs">
                    <div class="flex justify-between gap-3"><span class="whitespace-nowrap text-muted">{{ __('Início do Leilão:') }}</span><span class="text-right">{{ $date($a->start) }}</span></div>
                    @if ($a->open || (int) $a->status === 0)
                        <div class="flex justify-between gap-3"><span class="inline-flex items-center gap-1 whitespace-nowrap text-muted"><x-icon name="clock" class="w-3 h-3" />{{ __('Tempo Restante:') }}</span><strong><x-countdown :until="$a->end" /></strong></div>
                        <p class="text-right text-[10px] text-muted">{{ $date($a->end) }}</p>
                    @else
                        <div class="flex justify-between gap-3"><span class="inline-flex items-center gap-1 whitespace-nowrap text-muted"><x-icon name="clock" class="w-3 h-3" />{{ __('Fim do Leilão:') }}</span><strong class="text-right">{{ $date($a->end) }}</strong></div>
                    @endif
                </div>
                <div class="bz-price">
                    <span class="block text-[11px] text-muted">{{ $a->current_bid > 0 ? ($a->open ? __('Lance Atual:') : __('Lance Vencedor:')) : __('Lance Mínimo:') }}</span>
                    <span class="inline-flex items-center gap-1.5 text-[23px] font-semibold text-link"><x-number :value="$a->bid_value" /><x-coin :size="18" /></span>
                </div>
            </div>

            @if ($a->open && ! $isOwner)
                <div class="bz-hero-row flex flex-wrap items-center justify-end gap-2">
                    @if ($myLimit > 0)
                        <span class="mr-auto text-[11px]">{{ __('Meu limite:') }} <strong><x-number :value="$myLimit" /></strong>
                            @if ((int) $a->bidder_account_id === auth()->id())<x-badge variant="success" soft>{{ __('Vencendo') }}</x-badge>@else<x-badge variant="danger" soft>{{ __('Superado') }}</x-badge>@endif
                        </span>
                    @endif
                    @auth
                        <form method="GET" action="{{ route('bazaar.bid', $a->id) }}" class="flex gap-1.5">
                            <x-input name="amount" type="number" min="{{ $a->min_bid }}" placeholder="{{ App\Support\DisplayNumber::format($a->min_bid) }}" aria-label="{{ __('Valor do lance') }}" class="w-32 text-center" />
                            <x-button size="sm" icon="gavel">{{ __('Dar Lance') }}</x-button>
                        </form>
                    @else
                        <x-button size="sm" icon="log-in" :href="route('login')">{{ __('Entre para dar lances') }}</x-button>
                    @endauth
                </div>
            @endif

            @if ($canCancel)
                <div class="bz-hero-row flex flex-wrap items-center justify-end gap-2">
                    <span class="mr-auto text-[11px] text-muted">{{ $cancelRefunds ? __('O leilão ainda não começou: ao cancelar, a taxa é devolvida.') : __('Sem lances até agora: você pode cancelar, mas a taxa não é devolvida.') }}</span>
                    <x-bazaar.cancel :auction="$a" />
                </div>
            @endif

            @if ($a->highlights)
                <ul class="bz-hero-row space-y-1">
                    @foreach ($a->highlights as $h)
                        <li class="flex items-center gap-1.5 text-xs"><x-icon :name="$h['icon']" class="w-3.5 h-3.5 shrink-0 text-success" />{{ $h['text'] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-panel>

    <x-panel title="{{ __('Detalhes do Personagem') }}" icon="user">
        <x-bazaar.tabs :tabs="$tabs" :active="$tab" :url="$url">
            @switch($tab)
                @case('general')
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
                        <x-bazaar.stats :rows="$details['general']" />
                        <x-bazaar.stats>
                            @foreach ($details['skills'] as $skill)
                                <x-bazaar.skill-bar :name="$skill['name']" :level="$skill['level']" :percent="$skill['percent']" :magic="$skill['magic']" />
                            @endforeach
                        </x-bazaar.stats>
                        <x-bazaar.stats :rows="$details['progress']" />
                        <x-bazaar.stats :rows="$details['charm_points']" />
                    </div>
                    <x-bazaar.stats :rows="$details['extra']" class="mt-3" />
                    @break

                @case('items')
                    <div class="space-y-3">
                        <x-bazaar.item-grid label="{{ __('Total de itens únicos') }}" :items="$itemGrids['items']" :total="count($details['items'])"
                            search="q" placeholder="{{ __('Buscar itens do jogador...') }}" :keep="['tab' => 'items', 'inbox_q' => request('inbox_q')]" />
                        <x-bazaar.item-grid label="{{ __('Total de itens da store inbox') }}" :items="$itemGrids['store_inbox']" :total="count($details['store_inbox'])"
                            search="inbox_q" placeholder="{{ __('Buscar itens da store inbox') }}" :keep="['tab' => 'items', 'q' => request('q')]" />
                    </div>
                    @break

                @case('cosmetics')
                    <div class="space-y-3">
                        <x-bazaar.cosmetics :title="__('Outfits')" icon="shirt" :items="$details['cosmetics']['outfits']" />
                        <x-bazaar.cosmetics :title="__('Montarias')" icon="footprints" :items="$details['cosmetics']['mounts']" empty="{{ __('Nenhuma.') }}" />
                        <x-bazaar.cosmetics :title="__('Familiares')" icon="paw-print" :items="$details['cosmetics']['familiars']" />
                    </div>
                    @break

                @case('blessings')
                    @php $owned = array_filter($details['blessings'], fn ($b) => $b['amount'] > 0); @endphp
                    <div class="bz-stats p-3">
                        @if ($owned)
                            <x-table>
                                <thead>
                                    <tr>
                                        @foreach (['amount' => __('Quantidade'), 'name' => __('Nome da Bênção')] as $col => $label)
                                            @php $next = $sort === $col && $sortDir === 'desc' ? 'asc' : 'desc'; @endphp
                                            <th @class(['w-2/5' => $col === 'amount'])>
                                                <a href="{{ $url }}?{{ http_build_query(['tab' => 'blessings', 'sort' => $col, 'dir' => $next]) }}" class="inline-flex items-center gap-1 hover:underline">
                                                    {{ $label }}<x-icon :name="$sort === $col ? ($sortDir === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down'" class="w-3 h-3 text-muted" />
                                                </a>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($owned as $b)
                                        <tr><td>{{ $b['amount'] }} x</td><td>{{ $b['name'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                        @else
                            <x-empty compact>{{ __('Nenhuma bênção.') }}</x-empty>
                        @endif
                    </div>
                    @break

                @case('charms')
                    <div class="bz-stats p-3">
                        @if ($details['charms'])
                            <x-table>
                                <thead>
                                    <tr>
                                        @foreach (['cost' => __('Custo'), 'category' => __('Tipo'), 'name' => __('Nome do Charm'), 'tier' => __('Grau')] as $col => $label)
                                            @php $next = $sort === $col && $sortDir === 'desc' ? 'asc' : 'desc'; @endphp
                                            <th @class(['w-24' => $col === 'cost' || $col === 'category', 'w-16 text-right' => $col === 'tier'])>
                                                <a href="{{ $url }}?{{ http_build_query(['tab' => 'charms', 'sort' => $col, 'dir' => $next] + ($showAll ? ['all' => 1] : [])) }}" class="inline-flex items-center gap-1 hover:underline">
                                                    {{ $label }}<x-icon :name="$sort === $col ? ($sortDir === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down'" class="w-3 h-3 text-muted" />
                                                </a>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($showAll ? $details['charms'] : array_slice($details['charms'], 0, 10) as $c)
                                        <tr>
                                            <td class="whitespace-nowrap">
                                                <x-number :value="$c['cost']" />
                                                @if ($c['category'] === 'Major')
                                                    <x-icon name="sparkle" class="inline w-3.5 h-3.5 text-danger" :aria-label="__('Charm Points')" :title="__('Charm Points')" />
                                                @else
                                                    <x-icon name="sparkles" class="inline w-3.5 h-3.5 text-purple" :aria-label="__('Minor Charm Echoes')" :title="__('Minor Charm Echoes')" />
                                                @endif
                                            </td>
                                            <td>{{ $c['category'] }}</td>
                                            <td title="{{ $c['type'] }}">{{ $c['name'] }}</td>
                                            <td class="text-right">{{ $c['tier'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                            @if (! $showAll && count($details['charms']) > 10)
                                <p class="mt-3 text-center text-xs">
                                    <span class="block italic text-muted">({{ count($details['charms']) - 10 }} {{ __('mais entradas)') }}</span>
                                    <a href="{{ $url }}?{{ http_build_query(array_filter(['tab' => 'charms', 'sort' => $sort, 'dir' => $sort ? $sortDir : null, 'all' => 1])) }}" class="rt-link">{{ __('[mostrar todos]') }}</a>
                                </p>
                            @endif
                        @else
                            <x-empty compact>{{ __('Nenhum charm desbloqueado.') }}</x-empty>
                        @endif
                    </div>
                    @break

                @case('titles')
                    <div class="bz-stats p-3">
                        @if ($details['titles'])
                            @php $next = $sort === 'name' && $sortDir === 'desc' ? 'asc' : 'desc'; @endphp
                            <x-table>
                                <thead>
                                    <tr>
                                        <th>
                                            <a href="{{ $url }}?{{ http_build_query(['tab' => 'titles', 'sort' => 'name', 'dir' => $next] + ($showAll ? ['all' => 1] : [])) }}" class="inline-flex items-center gap-1 hover:underline">
                                                {{ __('Título do Personagem') }}<x-icon :name="$sort === 'name' ? ($sortDir === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down'" class="w-3 h-3 text-muted" />
                                            </a>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($showAll ? $details['titles'] : array_slice($details['titles'], 0, 10) as $title)
                                        <tr><td title="{{ __('Desbloqueado em :title', ['title' => date('d/m/Y', $title['unlocked_at'])]) }}">{{ $title['name'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                            @if (! $showAll && count($details['titles']) > 10)
                                <p class="mt-3 text-center text-xs">
                                    <span class="block italic text-muted">({{ count($details['titles']) - 10 }} {{ __('mais entradas)') }}</span>
                                    <a href="{{ $url }}?{{ http_build_query(array_filter(['tab' => 'titles', 'sort' => $sort, 'dir' => $sort ? $sortDir : null, 'all' => 1])) }}" class="rt-link">{{ __('[mostrar todos]') }}</a>
                                </p>
                            @endif
                        @else
                            <x-empty compact>{{ __('Nenhum título.') }}</x-empty>
                        @endif
                    </div>
                    @break

                @case('bestiary')
                    <div class="bz-stats p-3">
                        <form method="GET" action="{{ $url }}" class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <input type="hidden" name="tab" value="bestiary">
                            <span class="text-xs text-muted">{{ __('Completo:') }} <strong class="text-ink"><x-number :value="$details['bestiary']['completed']" /> / <x-number :value="$details['bestiary']['total']" /></strong></span>
                            <x-input name="q" :value="request('q')" placeholder="{{ __('Buscar monstro...') }}" aria-label="{{ __('Buscar monstro') }}" class="w-40" />
                        </form>
                        @if ($list->total() > 0)
                            <x-table>
                                <thead><tr><th>{{ __('Monstro') }}</th><th class="w-28 text-right">Kills</th></tr></thead>
                                <tbody>
                                    @foreach ($list as $monster)
                                        <tr>
                                            <td>
                                                {{ $monster['name'] }}
                                                @if ($monster['completed'])<x-icon name="circle-check" class="ml-1 inline w-3.5 h-3.5 text-success" aria-label="{{ __('Completo') }}" />@endif
                                            </td>
                                            <td class="text-right"><x-number :value="$monster['kills']" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                            <x-pagination :paginator="$list" :label="__('monstros')" />
                        @else
                            <x-empty compact>{{ request('q') ? __('Nenhum monstro encontrado.') : __('Nenhum monstro no Bestiário.') }}</x-empty>
                        @endif
                    </div>
                    @break

                @case('mastery')
                    <div class="bz-stats p-3">
                        <form method="GET" action="{{ $url }}" class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <input type="hidden" name="tab" value="mastery">
                            <span class="text-xs text-muted">Mastery: <strong class="text-ink"><x-number :value="count($details['mastery'])" /></strong></span>
                            <x-input name="q" :value="request('q')" placeholder="{{ __('Buscar monstro...') }}" aria-label="{{ __('Buscar monstro') }}" class="w-40" />
                        </form>
                        @if ($details['mastery'])
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($details['mastery'] as $monster)
                                    <x-badge variant="gold" soft icon="crown">{{ $monster }}</x-badge>
                                @endforeach
                            </div>
                        @else
                            <x-empty compact>{{ request('q') ? __('Nenhum monstro encontrado.') : __('Nenhuma Animus Mastery.') }}</x-empty>
                        @endif
                    </div>
                    @break

                @case('bosstiary')
                    <div class="bz-stats p-3">
                        <form method="GET" action="{{ $url }}" class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <input type="hidden" name="tab" value="bosstiary">
                            <span class="text-xs text-muted">{{ __('Total de bosses:') }} <strong class="text-ink"><x-number :value="count($details['bosstiary'])" /></strong></span>
                            <x-input name="q" :value="request('q')" placeholder="{{ __('Buscar boss...') }}" aria-label="{{ __('Buscar boss') }}" class="w-40" />
                        </form>
                        @if ($list->total() > 0)
                            <x-table>
                                <thead>
                                    <tr>
                                        @foreach (['stage' => __('Etapa'), 'kills' => __('Mortes'), 'name' => __('Nome')] as $col => $label)
                                            @php $next = $sort === $col && $sortDir === 'desc' ? 'asc' : 'desc'; @endphp
                                            <th @class(['w-20' => $col !== 'name'])>
                                                <a href="{{ $url }}?{{ http_build_query(array_filter(['tab' => 'bosstiary', 'q' => request('q'), 'sort' => $col, 'dir' => $next])) }}" class="inline-flex items-center gap-1 hover:underline">
                                                    {{ $label }}<x-icon :name="$sort === $col ? ($sortDir === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down'" class="w-3 h-3 text-muted" />
                                                </a>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($list as $boss)
                                        <tr>
                                            <td>{{ $boss['stage'] }}</td>
                                            <td><x-number :value="$boss['kills']" /> x</td>
                                            <td title="{{ ucfirst($boss['rarity']) }}">{{ $boss['name'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                            <x-pagination :paginator="$list" :label="__('bosses')" />
                        @else
                            <x-empty compact>{{ request('q') ? __('Nenhum boss encontrado.') : __('Nenhum boss derrotado.') }}</x-empty>
                        @endif
                    </div>
                    @break

                @case('gems')
                    <div class="bz-stats p-3">
                        @if ($details['gems'])
                            <x-table scroll>
                                <thead><tr><th class="w-16">Gem</th><th>Mod 1</th><th>Mod 2</th><th>Mod 3</th></tr></thead>
                                <tbody>
                                    @foreach ($details['gems'] as $gem)
                                        <tr>
                                            <td title="{{ __('Gem :gem (:gem2)', ['gem' => $gem['affinity'], 'gem2' => $gem['quality']]) }}">
                                                <x-icon name="gem" @class(['w-5 h-5', $gem['color']]) />
                                                <span class="block text-[9px] text-muted">{{ $gem['quality'] }}</span>
                                                @if ($gem['active'])<x-badge variant="success" soft class="mt-0.5">{{ __('Ativa') }}</x-badge>@endif
                                            </td>
                                            @foreach ($gem['mods'] as $mod)
                                                <td class="text-[11px]">
                                                    @if ($mod)
                                                        {{ $mod['text'] }}
                                                        @if ($mod['spell'])<span class="block text-[10px] text-muted">{{ $mod['spell'] }}</span>@endif
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                        @else
                            <x-empty compact>{{ __('Nenhuma gem revelada.') }}</x-empty>
                        @endif
                    </div>
                    @break

                @case('proficiency')
                    <div class="bz-stats p-3">
                        @if ($details['proficiency'])
                            <x-table scroll>
                                <thead>
                                    <tr>
                                        @foreach (['name' => __('Arma'), 'level' => __('Nível'), 'experience' => __('Progresso Total'), 'mastered' => __('Maestria'), 'perks' => __('Perks Ativos')] as $col => $label)
                                            @php $next = $sort === $col && $sortDir === 'desc' ? 'asc' : 'desc'; @endphp
                                            <th @class(['text-right' => $col !== 'name'])>
                                                <a href="{{ $url }}?{{ http_build_query(['tab' => 'proficiency', 'sort' => $col, 'dir' => $next] + ($showAll ? ['all' => 1] : [])) }}" class="inline-flex items-center gap-1 hover:underline">
                                                    {{ $label }}<x-icon :name="$sort === $col ? ($sortDir === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down'" class="w-3 h-3 text-muted" />
                                                </a>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($showAll ? $details['proficiency'] : array_slice($details['proficiency'], 0, 10) as $w)
                                        <tr>
                                            <td class="capitalize">{{ $w['name'] }}</td>
                                            <td class="text-right">{{ $w['level'] }}</td>
                                            <td class="text-right"><x-number :value="$w['experience']" /></td>
                                            <td class="text-right">@if ($w['mastered'])<x-badge variant="gold" soft>{{ __('sim') }}</x-badge>@else {{ __('não') }} @endif</td>
                                            <td class="text-right">{{ $w['perks'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                            @if (! $showAll && count($details['proficiency']) > 10)
                                <p class="mt-3 text-center text-xs">
                                    <span class="block italic text-muted">({{ count($details['proficiency']) - 10 }} {{ __('mais entradas)') }}</span>
                                    <a href="{{ $url }}?{{ http_build_query(array_filter(['tab' => 'proficiency', 'sort' => $sort, 'dir' => $sort ? $sortDir : null, 'all' => 1])) }}" class="rt-link">{{ __('[mostrar todos]') }}</a>
                                </p>
                            @endif
                        @else
                            <x-empty compact>{{ __('Nenhuma arma com proficiência.') }}</x-empty>
                        @endif
                    </div>
                    @break

                @case('quests')
                    @php $quests = $showAll ? $details['quests'] : array_slice($details['quests'], 0, 10); @endphp
                    <div class="bz-stats p-3">
                        @if ($details['quests'])
                            <x-table>
                                <thead><tr><th class="w-14 text-center">Status</th><th>Quest</th></tr></thead>
                                <tbody>
                                    @foreach ($quests as $q)
                                        <tr>
                                            <td class="text-center">
                                                @if ($q['status'] === 'done')
                                                    <x-icon name="circle-check" class="inline w-4 h-4 text-success" title="{{ __('Concluída') }}" />
                                                @elseif ($q['status'] === 'started')
                                                    <x-icon name="circle-dot" class="inline w-4 h-4 text-warning" :title="__('Em andamento')" />
                                                @else
                                                    <x-icon name="circle" class="inline w-4 h-4 text-muted" title="{{ __('Não iniciada') }}" />
                                                @endif
                                                <span class="sr-only">{{ ['done' => __('Concluída'), 'started' => __('Em andamento'), 'none' => __('Não iniciada')][$q['status']] }}</span>
                                            </td>
                                            <td>{{ $q['name'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                            @if (! $showAll && count($details['quests']) > 10)
                                <p class="mt-3 text-center text-xs">
                                    <span class="block italic text-muted">({{ count($details['quests']) - 10 }} {{ __('mais entradas)') }}</span>
                                    <a href="{{ $url }}?tab=quests&amp;all=1" class="rt-link">{{ __('[mostrar todos]') }}</a>
                                </p>
                            @endif
                        @else
                            <x-empty compact>{{ __('Lista de quests indisponível.') }}</x-empty>
                        @endif
                    </div>
                    @break

                @case('achievements')
                    <div class="bz-stats p-3">
                        <form method="GET" action="{{ $url }}" class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <input type="hidden" name="tab" value="achievements">
                            <span class="text-xs text-muted">{{ __('Total de conquistas:') }} <strong class="text-ink"><x-number :value="count($details['achievements'])" /></strong></span>
                            <x-input name="q" :value="request('q')" placeholder="{{ __('Buscar...') }}" aria-label="{{ __('Buscar conquista') }}" class="w-40" />
                        </form>
                        @if ($list->total() > 0)
                            <x-table>
                                <thead><tr><th class="w-20 text-center">{{ __('Grau') }}</th><th>{{ __('Conquista') }}</th><th class="w-16 text-right">{{ __('Pontos') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($list as $ach)
                                        <tr>
                                            <td class="text-center"><x-badge :variant="$ach['grade_variant']" soft>{{ $ach['grade_label'] }}</x-badge></td>
                                            <td @if ($ach['description']) title="{{ $ach['description'] }}" @endif>{{ $ach['name'] }}</td>
                                            <td class="text-right">{{ $ach['points'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                            <x-pagination :paginator="$list" label="{{ __('conquistas') }}" />
                        @else
                            <x-empty compact>{{ request('q') ? __('Nenhuma conquista encontrada.') : __('Nenhuma conquista.') }}</x-empty>
                        @endif
                    </div>
                    @break

                @case('bounty')
                    <div class="bz-stats p-3">
                        <p class="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
                            <span>{{ __('Pontos de Bounty:') }} <strong class="text-ink"><x-number :value="$details['bounty']['points']" /></strong></span>
                            <span>{{ __('Total de Pontos de Bounty:') }} <strong class="text-ink"><x-number :value="$details['bounty']['earned']" /></strong></span>
                            <span>{{ __('Tokens de Reroll:') }} <strong class="text-ink"><x-number :value="$details['bounty']['rerolls']" /></strong></span>
                        </p>
                        <x-table>
                            <thead><tr><th>{{ __('Efeito') }}</th><th class="w-16 text-right">{{ __('Nível') }}</th><th class="w-20 text-right">{{ __('Valor') }}</th></tr></thead>
                            <tbody>
                                @foreach ($details['bounty']['effects'] as $effect)
                                    <tr><td>{{ $effect['name'] }}</td><td class="text-right">{{ $effect['level'] }}</td><td class="text-right"><x-number :value="$effect['value']" :decimals="2" />%</td></tr>
                                @endforeach
                            </tbody>
                        </x-table>
                    </div>
                    @break

                @case('hirelings')
                    <div class="space-y-3">
                        <div class="bz-stats flex flex-wrap gap-x-6 gap-y-1 px-3 py-2.5 text-xs text-muted">
                            <span>{{ __('Hirelings:') }} <strong class="text-ink">{{ count($details['hirelings']) }}</strong></span>
                            <span>{{ __('Trabalhos de Hireling:') }} <strong class="text-ink">{{ count($details['hireling_jobs']) }}</strong></span>
                            <span>{{ __('Outfits de Hireling:') }} <strong class="text-ink">{{ count($details['hireling_outfits']) }}</strong></span>
                        </div>
                        <section class="bz-stats">
                            <h3 class="bz-cosmetics-title">{{ __('Trabalhos de Hireling') }}</h3>
                            <div class="flex flex-wrap gap-1.5 p-3">
                                @forelse ($details['hireling_jobs'] as $job)
                                    <x-badge soft>{{ $job }}</x-badge>
                                @empty
                                    <p class="text-xs text-muted">{{ __('Nenhum trabalho.') }}</p>
                                @endforelse
                            </div>
                        </section>
                        <x-bazaar.cosmetics :title="__('Outfits de Hireling')" icon="shirt" :items="$details['hireling_outfits']" />
                        @if ($details['hirelings'])
                            <div class="bz-stats p-3">
                                <x-table>
                                    <thead><tr><th>Hireling</th><th>{{ __('Sexo') }}</th><th class="text-right">{{ __('Situação') }}</th></tr></thead>
                                    <tbody>
                                        @foreach ($details['hirelings'] as $h)
                                            <tr><td>{{ $h['name'] }}</td><td>{{ $h['sex'] }}</td><td class="text-right">@if ($h['active'])<x-badge variant="success" soft>{{ __('Ativo') }}</x-badge>@else<x-badge soft>{{ __('Guardado') }}</x-badge>@endif</td></tr>
                                        @endforeach
                                    </tbody>
                                </x-table>
                            </div>
                        @endif
                    </div>
                    @break
            @endswitch
        </x-bazaar.tabs>
    </x-panel>
@endsection
