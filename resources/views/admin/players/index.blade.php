@extends('layouts.admin')

@section('title', 'Accounts')

@php
    $now = time();
    $maxDay = max(1, ...array_column($overview['daily'], 'total'));
    $keep = array_filter(['q' => $search, 'filter' => $filter === 'all' ? null : $filter, 'sort' => $sort === 'recent' ? null : $sort]);
@endphp

@section('header')
    <x-admin.page-header title="Accounts" :crumbs="['Jogadores' => null]" description="Search for the account number or name, e-mail, character name or IP." />
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Accounts" icon="users" :hint="App\Support\DisplayNumber::format($overview['new7']).' new in the last 7 days'" :href="route('admin.players', ['filter' => 'new'])"><x-number :value="$overview['total']" /></x-admin.kpi>
        <x-admin.kpi label="Online now" icon="wifi" hint="Character accounts in the game" :href="route('admin.players', ['filter' => 'online'])"><x-number :value="$overview['online']" /></x-admin.kpi>
        <x-admin.kpi label="Com VIP" icon="crown" :href="route('admin.players', ['filter' => 'vip'])"><x-number :value="$overview['vip']" /></x-admin.kpi>
        <x-admin.kpi label="Banidas" icon="gavel" hint="Bans in force" :href="route('admin.players', ['filter' => 'banned'])"><x-number :value="$overview['banned']" /></x-admin.kpi>
    </div>

    <x-admin.card title="Accounts created per day" icon="chart-column">
        <div class="rt-admin-daybars h-20" role="img" aria-label="Accounts created per day in the last 30 days">
            @foreach ($overview['daily'] as $day)
                <span title="{{ $day['date']->format('d/m') }}: {{ $day['total'] }} {{ $day['total'] === 1 ? 'account' : 'accounts' }}" style="height: {{ max(4, round($day['total'] / $maxDay * 100)) }}%" @class(['is-empty' => $day['total'] === 0])></span>
            @endforeach
        </div>
        <p class="mt-1 flex justify-between gap-2 text-[10px] text-muted">
            <span><x-date :value="$overview['daily'][0]['date']" format="day" /></span>
            <span>Last 30 days</span>
            <span><x-date :value="end($overview['daily'])['date']" format="day" /></span>
        </p>
    </x-admin.card>

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($filters as $key => $label)
                    <x-admin.chip :href="route('admin.players', array_merge($keep, ['filter' => $key === 'all' ? null : $key]))" :active="$filter === $key">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <x-search-bar :action="route('admin.players')" name="q" :value="$search" placeholder="Sir Test, tester@example.com, 42, 10.0.0.5" label="Search Account" button="Buscar" input-class="w-64 max-w-full" :keep="['filter' => $filter === 'all' ? null : $filter]">
                <x-select name="sort" :options="$sorts" :selected="$sort" aria-label="Sort By" class="w-44" />
            </x-search-bar>
        </x-slot:actions>

        @if ($isIp)
            <x-alert type="info" icon="network" class="m-3">Character accounts that last entered the game by IP <strong>{{ $search }}</strong>.</x-alert>
        @endif

        @if ($accounts->isEmpty())
            <x-admin.empty icon="user-search">No accounts found.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th class="text-right">Nº</th>
                        <th>Account</th>
                        <th>Main character</th>
                        <th class="text-right">Characters</th>
                        <th>Last login in the game</th>
                        <th class="text-right">Coins</th>
                        <th>Created</th>
                        <th>Situation</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($accounts as $a)
                        <tr data-href="{{ route('admin.players.show', $a->id) }}" @class(['cursor-pointer', 'rt-admin-row-alert' => $a->banned])>
                            <td class="text-right text-muted">{{ $a->id }}</td>
                            <td>
                                <a href="{{ route('admin.players.show', $a->id) }}" class="rt-link font-semibold">{{ $a->name }}</a>
                                <span class="block text-[10px] text-muted">{{ $a->email ?: 'sem e-mail' }}</span>
                            </td>
                            <td>
                                @if ($a->main_character)
                                    {{ $a->main_character }}
                                    <x-character.summary :vocation="(int) $a->main_vocation" :level="$a->main_level" class="block text-[10px] text-muted" />
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-right">{{ $a->characters }}</td>
                            <td class="whitespace-nowrap">
                                @if ($a->online)
                                    <x-badge variant="success" soft icon="wifi">Online</x-badge>
                                @elseif ($a->last_login)
                                    <span title="{{ Illuminate\Support\Carbon::createFromTimestamp((int) $a->last_login)->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}"><x-date :value="(int) $a->last_login" format="relative" /></span>
                                @else
                                    <span class="text-muted">Nunca</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right"><x-coin :size="14" /><x-number :value="$a->total_coins" /></td>
                            <td class="whitespace-nowrap">{{ $a->creation ? Illuminate\Support\Carbon::createFromTimestamp((int) $a->creation)->setTimezone(config('app.timezone'))->format('d/m/Y') : '—' }}</td>
                            <td class="whitespace-nowrap">
                                @if ($a->banned)<x-badge variant="danger" soft>Banida</x-badge>@endif
                                @if ($a->premdays > 0 || $a->lastday > $now)<x-badge variant="gold" soft>VIP</x-badge>@endif
                                @if (! $a->banned && $a->premdays <= 0 && $a->lastday <= $now)<span class="text-muted">—</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($accounts->hasPages())
            <x-slot:footer><x-pagination :paginator="$accounts" label="accounts" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
