@extends('layouts.app')

@section('title', $title)

@php
    $routeName = ['current' => 'bazaar', 'history' => 'bazaar.history', 'mine' => 'bazaar.mine', 'bids' => 'bazaar.bids', 'watched' => 'bazaar.watched'][$tab];
    $panelIcon = ['current' => 'gavel', 'history' => 'history', 'mine' => 'store', 'bids' => 'gavel', 'watched' => 'star'][$tab];
    $date = fn ($d) => $d->translatedFormat('M d, Y, H:i');
    $isHistory = $tab === 'history';
    $showFilters = in_array($tab, ['current', 'history', 'watched'], true);
    $showSearch = $tab !== 'watched';
    $empty = [
        'bids' => ['gavel', 'You haven\'t bid yet.', true],
        'mine' => ['store', 'You haven\'t had character auctions in the last 30 days.', false],
        'watched' => ['star', 'You\'re still not watching any auctions.', true],
    ][$tab] ?? ['search-x', 'No auction found.', false];
    $world = $gameWorld->name;
    $statusLook = [3 => ['trophy', 'text-success'], 4 => ['circle-x', 'text-danger'], 5 => ['circle-x', 'text-danger'], 0 => ['calendar-clock', 'text-muted']];
@endphp

@section('content')
    <x-panel :title="$title" :icon="$panelIcon">
        <x-status />
        <p class="mb-3 text-xs">{{ $intro }}</p>
        @if ($tab === 'mine')
            <ul class="-mt-1 mb-3 list-disc pl-5 text-xs">
                <li>They're about to start.</li>
                <li>are currently in progress.</li>
                <li>have been successfully completed recently</li>
                <li>foram cancelados recentemente</li>
            </ul>
        @endif

        @if ($showFilters)
        <x-card as="form" method="GET" action="{{ route($routeName) }}" class="text-xs" data-filter-tabs data-loading data-loading-target="#bz-results">
            <input type="hidden" name="tab" value="{{ $f['tab'] }}" data-filter-tab-input>
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
                <div class="flex gap-1" role="tablist">
                    @foreach (\App\Support\Bazaar::FILTER_TABS as $key => [$label, $icon])
                        <button type="button" role="tab" @class(['bz-ftab', 'is-active' => $f['tab'] === $key]) data-filter-tab="{{ $key }}" aria-selected="{{ $f['tab'] === $key ? 'true' : 'false' }}"><x-icon :name="$icon" class="w-4 h-4" />{{ $label }}</button>
                    @endforeach
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route($routeName) }}" class="rt-link inline-flex items-center gap-1 text-[11px]"><x-icon name="rotate-ccw" class="w-3 h-3" />Clear Filters</a>
                    <x-button size="sm">Aplicar</x-button>
                </div>
            </div>

            <div class="space-y-2 py-3" data-filter-pane="general" @if ($f['tab'] !== 'general') hidden @endif>
                <div class="bz-frow">
                    <label for="bz-world">Worlds:</label>
                    <div class="flex gap-2">
                        <x-select id="bz-world" name="world" class="min-w-0 flex-1 sm:max-w-56">
                            <option value="">All Worlds</option>
                            <option value="{{ $world }}" @selected($f['world'] === $world)>{{ $world }}</option>
                        </x-select>
                        @if ($tab === 'current')
                            <x-select name="pvp" aria-label="PvP Type" class="min-w-0 flex-1 sm:max-w-40">
                                <option value="">(all PvP types)</option>
                                @foreach (\App\Support\Bazaar::PVP_TYPES as $type)<option value="{{ $type }}" @selected($f['pvp'] === $type)>{{ $type }}</option>@endforeach
                            </x-select>
                        @endif
                    </div>
                </div>
                <div class="bz-frow">
                    <label for="bz-voc">Vocations:</label>
                    <x-select id="bz-voc" name="vocation" class="sm:max-w-56">
                        <option value="">All Vocations</option>
                        @foreach (\App\Support\Bazaar::VOCATIONS as $id => [$label])<option value="{{ $id }}" @selected($f['vocation'] === $id)>{{ $label }}</option>@endforeach
                    </x-select>
                </div>
                <x-bazaar.range label="Level" name="level" :min="$f['level_min']" :max="$f['level_max']" />
                <x-bazaar.range label="Current bid" name="bid" :min="$f['bid_min']" :max="$f['bid_max']" />
                <div class="bz-frow">
                    <label for="bz-sort">Sort by:</label>
                    <div class="flex gap-2">
                        <x-select id="bz-sort" name="sort" class="min-w-0 flex-1 sm:max-w-40">@foreach (\App\Support\Bazaar::SORTS as $k => $l)<option value="{{ $k }}" @selected($f['sort'] === $k)>{{ $l }}</option>@endforeach</x-select>
                        <x-select name="dir" aria-label="Direction" class="min-w-0 flex-1 sm:max-w-44">
                            <option value="asc" @selected($f['dir'] === 'asc')>smaller / older</option>
                            <option value="desc" @selected($f['dir'] === 'desc')>largest / most recent</option>
                        </x-select>
                    </div>
                </div>
            </div>

            <div class="space-y-2 py-3" data-filter-pane="skills" @if ($f['tab'] !== 'skills') hidden @endif>
                <div class="bz-frow">
                    <label for="bz-skill">Skill:</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-select id="bz-skill" name="skill" class="w-44" data-enables="[data-skill-range]">
                            <option value="">(no type of skill)</option>
                            @foreach (\App\Support\Bazaar::SKILLS as $key => [$label])<option value="{{ $key }}" @selected($f['skill'] === $key)>{{ $label }}</option>@endforeach
                        </x-select>
                        <x-input name="skill_min" type="number" min="0" :value="$f['skill_min']" placeholder="Min" aria-label="Minimal Skills" class="w-28" data-skill-range :disabled="! $f['skill']" />
                        <span>-</span>
                        <x-input name="skill_max" type="number" min="0" :value="$f['skill_max']" placeholder="Max" aria-label="Maximum Skill" class="w-28" data-skill-range :disabled="! $f['skill']" />
                    </div>
                </div>
                <x-bazaar.range label="Magic Level" name="ml" :min="$f['ml_min']" :max="$f['ml_max']" />
            </div>

            <div class="space-y-2 py-3" data-filter-pane="extras" @if ($f['tab'] !== 'extras') hidden @endif>
                <x-bazaar.range label="Charm Points" name="charm" :min="$f['charm_min']" :max="$f['charm_max']" />
                <x-bazaar.range label="Boss Points" name="boss" :min="$f['boss_min']" :max="$f['boss_max']" />
            </div>

            <div class="space-y-3 border-t border-line pt-3">
                @if ($showSearch)
                    <div class="bz-frow items-start">
                        <label for="bz-search" class="pt-1.5">Search:</label>
                        <div class="space-y-1.5">
                            <div class="flex gap-2">
                                <x-input id="bz-search" name="search" :value="$f['search']" maxlength="30" placeholder="Character Name" class="flex-1" />
                                <x-button size="sm" icon="search">Search</x-button>
                            </div>
                            <div class="flex flex-wrap gap-4 text-link">
                                <x-radio name="search_by" value="name" :checked="$f['search_by'] === 'name'">Character Name</x-radio>
                                @unless ($isHistory)
                                    <x-radio name="search_by" value="item" :checked="$f['search_by'] === 'item'">Item Name</x-radio>
                                @endunless
                            </div>
                        </div>
                    </div>
                @endif
                @if ($isHistory || $tab === 'watched')
                    <div class="bz-frow">
                        <label for="bz-status">Status:</label>
                        <div class="flex flex-wrap items-center gap-4">
                            <x-select id="bz-status" name="status" class="sm:max-w-40">
                                <option value="">(all)</option>
                                @foreach ($isHistory ? \App\Support\Bazaar::HISTORY_FILTERS : \App\Support\Bazaar::WATCHED_FILTERS as $k => [$l])<option value="{{ $k }}" @selected($f['status'] === $k)>{{ $l }}</option>@endforeach
                            </x-select>
                            @if ($isHistory)<x-checkbox name="bought" :checked="$f['bought']">Apenas comprados</x-checkbox>@endif
                        </div>
                    </div>
                @endif
            </div>
        </x-card>
        @endif

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
            <x-filter-chips :filters="App\Support\Bazaar::activeFilters($f)" />
            <p class="ml-auto text-[11px] text-muted">Results: <x-number :value="$auctions->total()" /></p>
        </div>
        @if ($auctions->total() > 0)
            <x-pagination :paginator="$auctions" label="auctions" />
        @endif

        <div id="bz-results" @class(['pt-1', 'border-t border-line' => $auctions->total() > 0])>
            @forelse ($auctions as $a)
                @php [$statusIcon, $statusColor] = $statusLook[(int) $a->status] ?? ['hourglass', 'text-muted']; @endphp
                <article class="bz-card">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <a href="{{ route('bazaar.show', $a->id) }}" class="text-sm font-bold rt-link">{{ $a->name }}</a>
                            <p class="text-[11px] text-muted">Level: {{ $a->level }} . Vocation: {{ $a->vocation_name }} | {{ $a->sex_name }} . World: <a href="{{ route('worlds.show', $world) }}" class="rt-link">{{ $world }}</a></p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            @if ($tab === 'watched')
                                <form method="POST" action="{{ route('bazaar.watch', $a->id) }}">
                                    @csrf
                                    <button class="acc-action text-coin" title="Remove from List" aria-label="Parar de observar {{ $a->name }}"><x-icon name="star" class="w-4 h-4 fill-current" /></button>
                                </form>
                                <a href="{{ route('bazaar.show', $a->id) }}" class="acc-action text-muted" title="View details" aria-label="Ver detalhes de {{ $a->name }}"><x-icon name="eye" class="w-4 h-4" /></a>
                            @elseif ($a->open)
                                <x-button size="sm" icon="scan-eye" :href="route('bazaar.show', $a->id)">Resumo</x-button>
                                @auth
                                    <form method="POST" action="{{ route('bazaar.watch', $a->id) }}">
                                        @csrf
                                        <button @class(['bz-watch', 'is-on' => $a->watched]) title="{{ $a->watched ? 'Remove from bookmarks' : 'Add to Bookmarks' }}" aria-label="{{ $a->watched ? 'Remove from bookmarks' : 'Add to Bookmarks' }}"><x-icon name="star" class="w-4 h-4" /></button>
                                    </form>
                                @endauth
                            @else
                                <a href="{{ route('bazaar.show', $a->id) }}" class="acc-action text-muted" title="View details" aria-label="Ver detalhes de {{ $a->name }}"><x-icon name="eye" class="w-4 h-4" /></a>
                            @endif
                        </div>
                    </div>

                    <div class="mt-2 flex flex-wrap items-stretch gap-2">
                        <div class="bz-portrait"><x-icon name="user" class="w-7 h-7 text-muted" /></div>
                        <div class="bz-slots">
                            @for ($i = 0; $i < 4; $i++)
                                @if ($item = $a->items[$i] ?? null)
                                    <span class="bz-slot" title="{{ $item['name'] }}{{ $item['tier'] ? ' (tier '.$item['tier'].')' : '' }}"><x-icon name="package" class="w-4 h-4" />@if ($item['amount'] > 1)<span class="bz-item-count">{{ $item['amount'] > 99 ? '99+' : $item['amount'] }}</span>@endif</span>
                                @else
                                    <span class="bz-slot"></span>
                                @endif
                            @endfor
                        </div>
                        <dl class="bz-summary flex-1">
                            <dt>Start of Auction:</dt><dd>{{ $date($a->start) }}</dd>
                            @if ($a->open || (int) $a->status === 0)
                                <dt>Remaining Time:</dt><dd><strong><x-countdown :until="$a->end" /></strong><span class="block text-[10px] text-muted">{{ $date($a->end) }}</span></dd>
                                <dt>{{ $a->current_bid > 0 ? 'Current Bid:' : 'Minimum Bid:' }}</dt><dd class="inline-flex items-center justify-end gap-1 font-bold"><x-number :value="$a->bid_value" /><x-coin /></dd>
                            @else
                                <dt>End of Auction:</dt><dd>{{ $date($a->end) }}</dd>
                                <dt>{{ $a->current_bid > 0 ? 'Lance Vencedor:' : 'Minimum Bid:' }}</dt><dd @class(['inline-flex items-center justify-end gap-1 font-bold', 'text-danger' => $a->current_bid > 0])><x-number :value="$a->bid_value" /><x-coin /></dd>
                            @endif
                            @if ($tab === 'bids')
                                <dt>My Bid Limit:</dt><dd><x-number :value="$a->my_limit" /> @if ((int) $a->bidder_account_id === auth()->id())<span class="text-[10px] font-semibold text-success">({{ $a->open ? 'vencendo' : 'vencedor' }})</span>@else<span class="text-[10px] text-danger">(superado)</span>@endif</dd>
                            @endif
                        </dl>
                        @if ($a->open)
                            @if ((int) $a->seller_account_id !== auth()->id())
                                <form method="GET" action="{{ route('bazaar.bid', $a->id) }}" class="bz-bid">
                                    <x-input name="amount" type="number" min="{{ $a->min_bid }}" placeholder="{{ App\Support\DisplayNumber::format($a->min_bid) }}" aria-label="Dar Lance: {{ $a->name }}" />
                                    <x-button size="sm" block>Dar Lance</x-button>
                                </form>
                            @endif
                        @else
                            <div class="bz-bid items-center {{ $statusColor }}"><span class="inline-flex items-center gap-1.5 text-xs font-semibold"><x-icon :name="$statusIcon" class="w-4 h-4" />{{ $a->status_label }}</span></div>
                        @endif
                    </div>

                    @if ($tab === 'mine' && \App\Support\BazaarCancellation::allowed($a))
                        <x-bazaar.cancel :auction="$a" class="mt-2 flex justify-end" />
                    @endif

                    @if ($a->highlights)
                        <ul class="mt-2 space-y-1 border-t border-line pt-2 text-[11px]">
                            @foreach ($a->highlights as $h)
                                <li class="flex items-center gap-1.5"><x-icon :name="$h['icon']" class="w-3.5 h-3.5 shrink-0 text-success" />{{ $h['text'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @empty
                <div class="py-10 text-center text-xs">
                    <x-icon :name="$empty[0]" class="mx-auto mb-3 w-10 h-10 text-muted opacity-60" />
                    <p>{{ $empty[1] }}</p>
                    @if ($empty[2])<x-button size="sm" :href="route('bazaar')" class="mt-3">See Auctions</x-button>@endif
                </div>
            @endforelse
        </div>
        @if ($auctions->count() > 5)<x-pagination :paginator="$auctions" label="auctions" />@endif
    </x-panel>
@endsection
