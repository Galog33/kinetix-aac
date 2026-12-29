@extends('layouts.admin')

@section('title', 'Log de auditoria')

@php
    $keep = array_filter([
        'actor' => $actor, 'action' => $action, 'group' => $group, 'from' => $from, 'to' => $to, 'search' => $search,
        'target' => $target ? implode(':', $target) : null, 'views' => $views ? null : '0',
    ], fn ($v) => $v !== null && $v !== '');
    $maxDay = max(1, ...array_column($daily, 'total'));
@endphp

@section('header')
    <x-admin.page-header title="Log de auditoria" :crumbs="['Sistema' => null]"
        description="Everything the staff does for the site or the terminal. Records cannot be changed or erased.">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="download" :href="route('admin.audit.export', $keep)">Exportar CSV</x-button>
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="list"><strong><x-number :value="$logs->total()" /></strong> {{ $logs->total() === 1 ? 'registro' : 'registros' }}{{ $filtered ? ' with these filters' : '' }}</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Actions today" icon="calendar-check" :href="route('admin.audit', ['from' => now()->setTimezone(config('app.timezone'))->format('Y-m-d')])"><x-number :value="$stats['today']" /></x-admin.kpi>
        <x-admin.kpi label="Actions in 7 days" icon="activity" hint="Includes open account cards"><x-number :value="$stats['week']" /></x-admin.kpi>
        <x-admin.kpi label="Active members" icon="users" hint="They've done something in the last seven days.">{{ $stats['activeMembers'] }}</x-admin.kpi>
        <x-admin.kpi label="Sensitive actions in 7 days" icon="shield-alert" hint="Coins, credits, positions and bans"><x-number :value="$stats['sensitiveWeek']" /></x-admin.kpi>
    </div>

    <x-admin.card title="Actions per day" icon="chart-column">
        <div class="rt-admin-daybars h-20" role="img" aria-label="Actions per day in the last 30 days">
            @foreach ($daily as $day)
                <span title="{{ $day['date']->format('d/m') }}: {{ $day['total'] }} {{ $day['total'] === 1 ? 'action' : 'actions' }}" style="height: {{ max(4, round($day['total'] / $maxDay * 100)) }}%" @class(['is-empty' => $day['total'] === 0])></span>
            @endforeach
        </div>
        <p class="mt-1 flex justify-between gap-2 text-[10px] text-muted">
            <span><x-date :value="$daily[0]['date']" format="day" /></span>
            <span class="text-center">Last 30 days, with whose filters, action and target.</span>
            <span><x-date :value="end($daily)['date']" format="day" /></span>
        </p>
    </x-admin.card>

    @if ($target)
        <x-alert type="info" icon="history">
            Showing only the history of <strong>{{ $targetLabel ?? $target[0].' #'.$target[1] }}</strong>.
            <a href="{{ route('admin.audit', array_diff_key($keep, ['target' => 1])) }}" class="rt-link">Ver tudo</a>
        </x-alert>
    @endif

    <x-admin.card flush>
        <x-slot:actions>
            <div class="flex w-full flex-col gap-2">
                <div class="flex flex-wrap gap-1.5">
                    <x-admin.chip :href="route('admin.audit', array_diff_key($keep, ['group' => 1, 'action' => 1]))" :active="$group === '' && $action === ''">All</x-admin.chip>
                    @foreach ($groups as $key => $label)
                        <x-admin.chip :href="route('admin.audit', array_merge(array_diff_key($keep, ['action' => 1]), ['group' => $key]))" :active="$group === $key">{{ $label }}</x-admin.chip>
                    @endforeach
                    <x-admin.chip :href="route('admin.audit', $views ? array_merge($keep, ['views' => '0']) : array_diff_key($keep, ['views' => 1]))" :active="! $views">Sem fichas abertas</x-admin.chip>
                </div>
                <form method="GET" action="{{ route('admin.audit') }}" class="flex flex-wrap items-center gap-1.5">
                    @if ($group !== '')<input type="hidden" name="group" value="{{ $group }}">@endif
                    @if ($target)<input type="hidden" name="target" value="{{ implode(':', $target) }}">@endif
                    @if (! $views)<input type="hidden" name="views" value="0">@endif
                    <x-select name="actor" :options="$actors" :selected="$actor" placeholder="The whole staff" aria-label="Quem" class="w-40" />
                    <x-select name="action" :options="$actions" :selected="$action" placeholder="All actions" aria-label="Action" class="w-44" />
                    <x-input type="date" name="from" :value="$from" aria-label="De" title="De" class="w-36" />
                    <x-input type="date" name="to" :value="$to" aria-label="Until" title="Until" class="w-36" />
                    <x-input type="search" name="search" :value="$search" maxlength="60" placeholder="Target, motive or IP" aria-label="Search" class="w-44" />
                    <x-button size="sm" icon="search" class="h-[30px]">Filtrar</x-button>
                    @if ($filtered)
                        <x-button variant="secondary" size="sm" :href="route('admin.audit')" icon="x" class="h-[30px]">Clear</x-button>
                    @endif
                </form>
            </div>
        </x-slot:actions>
        <x-admin.audit-table :logs="$logs" />
        <x-slot:footer>
            @if ($logs->hasPages())
                <x-pagination :paginator="$logs" label="records" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">Lines with red stripe are sensitive actions. Click who did it to see only the actions of this person, or the <x-icon name="history" class="inline h-3 w-3" /> next to the target to see his history. Pass the mouse on the IP to see the browser.</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
