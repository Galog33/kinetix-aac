@extends('layouts.admin')

@section('title', 'Dashboard')

@php
    $chart = fn (array $days, string $key) => max(1, ...array_column($days, $key));
@endphp

@section('header')
    <x-admin.page-header :title="$greeting.', '.($member->account?->name ?? 'staff')" description="Summary of the server and what's waiting for the staff.">
        <x-slot:meta>
            <x-admin.meta icon="shield-check">{{ $member->role->label() }}</x-admin.meta>
            <x-admin.meta icon="globe">Worlds: {{ $member->worldsLabel() }}</x-admin.meta>
            <x-admin.meta icon="activity">You: <strong>{{ $mine['today'] }}</strong> {{ $mine['today'] === 1 ? 'action' : 'actions' }} Today, {{ $mine['month'] }} in 30 days</x-admin.meta>
            @if ($mine['tickets'])
                <x-admin.meta icon="life-buoy"><a href="{{ route('admin.tickets', ['owner' => 'mine']) }}" class="rt-link"><strong>{{ $mine['tickets'] }}</strong> {{ $mine['tickets'] === 1 ? 'open ticket' : 'tickets abertos' }} with you</a></x-admin.meta>
            @endif
        </x-slot:meta>
        @if ($shortcuts)
            <x-slot:actions>
                @foreach ($shortcuts as $shortcut)
                    <x-button variant="secondary" size="sm" :href="$shortcut['href']" :icon="$shortcut['icon']">{{ $shortcut['label'] }}</x-button>
                @endforeach
            </x-slot:actions>
        @endif
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($kpis as $kpi)
            <x-admin.kpi :label="$kpi['label']" :icon="$kpi['icon']" :href="$kpi['href']" :hint="$kpi['hint']" :alert="$kpi['alert']">{{ $kpi['value'] }}</x-admin.kpi>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        @if ($attention)
            <x-admin.card title="Needs attention" icon="bell" flush>
                <x-admin.attention :items="$attention" />
            </x-admin.card>
        @endif

        @if ($revenueDaily !== null || $accountsDaily !== null)
            <x-admin.card title="Last 30 days" icon="chart-column">
                <div class="space-y-4">
                    @if ($revenueDaily !== null)
                        @php($maxRevenue = $chart($revenueDaily, 'cents'))
                        <div>
                            <p class="mb-1 flex justify-between text-[11px]"><span class="font-semibold">Revenue per day</span><a href="{{ route('admin.payments') }}" class="rt-link">Payments</a></p>
                            <div class="rt-admin-daybars h-16" role="img" aria-label="Revenue per day in the last 30 days">
                                @foreach ($revenueDaily as $day)
                                    <span title="{{ $day['date']->format('d/m') }}: {{ App\Support\Shop::money($day['cents'], $currency) }}" style="height: {{ max(4, round($day['cents'] / $maxRevenue * 100)) }}%" @class(['is-empty' => $day['cents'] === 0])></span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if ($accountsDaily !== null)
                        @php($maxAccounts = $chart($accountsDaily, 'total'))
                        <div>
                            <p class="mb-1 flex justify-between text-[11px]"><span class="font-semibold">Accounts created per day</span><a href="{{ route('admin.players') }}" class="rt-link">Accounts</a></p>
                            <div class="rt-admin-daybars h-16" role="img" aria-label="Accounts created per day in the last 30 days">
                                @foreach ($accountsDaily as $day)
                                    <span title="{{ $day['date']->format('d/m') }}: {{ $day['total'] }} {{ $day['total'] === 1 ? 'account' : 'accounts' }}" style="height: {{ max(4, round($day['total'] / $maxAccounts * 100)) }}%" @class(['is-empty' => $day['total'] === 0])></span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <p class="flex justify-between text-[10px] text-muted">
                        <span><x-date :value="now()->setTimezone(config('app.timezone'))->subDays(29)" format="day" /></span>
                        <span>Pass the mouse on a bar to see the day</span>
                        <span><x-date :value="now()" format="day" /></span>
                    </p>
                </div>
            </x-admin.card>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <div class="space-y-4">
            <x-admin.card title="Worlds" icon="globe" flush>
                <x-table scroll>
                    <thead>
                        <tr>
                            <th>World</th>
                            <th>Address</th>
                            <th>PvP Type</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($worlds as $world)
                            <tr>
                                <td><a href="{{ route('worlds.show', $world['slug']) }}" class="rt-link" target="_blank">{{ $world['name'] }}</a> <span class="text-[10px] text-muted">#{{ $world['id'] }}</span></td>
                                <td class="whitespace-nowrap text-muted">{{ $world['address'] }}</td>
                                <td><x-world.pvp-badge :type="$world['pvp']" /></td>
                                <td><x-badge :variant="$world['up'] ? 'success' : 'danger'" soft>{{ $world['up'] ? 'Online' : 'Offline' }}</x-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </x-admin.card>

            <x-admin.card title="In the game now" icon="wifi" flush>
                <x-slot:toolbar><span class="text-[11px] text-muted">Online characters, from the biggest to the smallest level.</span></x-slot:toolbar>
                @if ($onlinePlayers->isEmpty())
                    <x-admin.empty icon="wifi-off">No one's online now.</x-admin.empty>
                @else
                    <x-table>
                        <tbody>
                            @foreach ($onlinePlayers as $player)
                                <tr>
                                    <td>
                                        <x-character.link :name="$player->name" class="font-semibold" external />
                                        <x-character.summary :vocation="(int) $player->vocation" :level="$player->level" class="block text-[10px] text-muted" />
                                    </td>
                                    <td class="text-right">
                                        @can('players.view')
                                            <x-button variant="secondary" size="sm" :href="route('admin.players.show', $player->account_id)" icon="user">Account</x-button>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>
        </div>

        <div class="space-y-4">
            @if ($latestOrders !== null)
                <x-admin.card title="Latest sales" icon="receipt" flush>
                    <x-slot:actions><x-button variant="secondary" size="sm" :href="route('admin.payments')" icon-right="chevron-right">Ver tudo</x-button></x-slot:actions>
                    @if ($latestOrders->isEmpty())
                        <x-admin.empty icon="receipt">No sale yet.</x-admin.empty>
                    @else
                        <x-table>
                            <tbody>
                                @foreach ($latestOrders as $order)
                                    <tr data-href="{{ route('admin.payments.show', $order) }}" class="cursor-pointer">
                                        <td>
                                            <a href="{{ route('admin.payments.show', $order) }}" class="rt-link">{{ $order->product_name }}</a>
                                            <span class="block text-[10px] text-muted">{{ $orderAccounts[$order->account_id] ?? '#'.$order->account_id }} · <x-date :value="$order->paid_at" format="relative" /></span>
                                        </td>
                                        <td class="whitespace-nowrap text-right font-semibold">{{ App\Support\Shop::money((int) $order->amount, $order->currency) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-table>
                    @endif
                </x-admin.card>
            @endif

            <x-admin.card title="Your access" icon="shield-check">
                <details class="rt-admin-details text-xs" @if ($latestOrders === null) open @endif>
                    <summary>What can you do like {{ $member->role->label() }} ({{ count($permissions) }})</summary>
                    <ul class="mt-2 grid grid-cols-1 gap-1 sm:grid-cols-2">
                        @foreach ($permissions as $permission)
                            <li class="flex items-center gap-1.5"><x-icon name="check" class="h-3 w-3 shrink-0 text-success" />{{ $permission }}</li>
                        @endforeach
                    </ul>
                </details>
            </x-admin.card>
        </div>
    </div>

    @if ($recent !== null)
        <x-admin.card title="Last actions of the staff" icon="scroll-text" flush>
            <x-slot:actions><x-button variant="secondary" size="sm" :href="route('admin.audit', ['views' => '0'])" icon-right="chevron-right">Ver tudo</x-button></x-slot:actions>
            <x-admin.audit-table :logs="$recent" />
        </x-admin.card>
    @endif
@endsection
