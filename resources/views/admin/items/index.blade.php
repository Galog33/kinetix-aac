@extends('layouts.admin')

@section('title', 'Item Search')

@section('header')
    <x-admin.page-header title="Item Search" :crumbs="['Jogadores' => null]"
        description="Who has an item and where it is: inventory (with backpacks), depot, inbox and stash. Use to investigate dupe, lost item or item that should not exist." />
@endsection

@section('content')
    <x-admin.card>
        <x-search-bar :action="route('admin.items')" name="q" :value="$search" placeholder="magic plate armor ou 3366"
            label="Item name or number" button="Buscar" input-class="min-w-0 flex-1" />
        @unless ($catalog)
            <x-alert type="warning" class="mt-3">
                The site did not find the server items.xml (config.lua folder). For now, search for the item number.
            </x-alert>
        @endunless
    </x-admin.card>

    @if ($search !== '' && ! $item)
        <x-admin.card :title="$suggestions ? 'Which one of these items?' : null" icon="list">
            @if ($suggestions)
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($suggestions as $name)
                        <x-admin.chip :href="route('admin.items', ['q' => $name])">{{ $name }}</x-admin.chip>
                    @endforeach
                </div>
                @if (count($suggestions) === App\Support\ItemSearch::SUGGESTIONS)
                    <p class="mt-2 text-[11px] text-muted">Showing the first {{ count($suggestions) }}. Enter more of the name to narrow the results.</p>
                @endif
            @else
                <x-admin.empty icon="package-x">No items with "{{ $search }}" in the name.</x-admin.empty>
            @endif
        </x-admin.card>
    @endif

    @if ($item)
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <x-admin.kpi label="Characters" icon="users" :hint="App\Support\DisplayNumber::format($result['accounts']).' '.($result['accounts'] === 1 ? 'account' : 'accounts')"><x-number :value="$result['characters']" /></x-admin.kpi>
            <x-admin.kpi label="Units in the game" icon="package" hint="Everywhere"><x-number :value="$result['units']" /></x-admin.kpi>
            <x-admin.kpi label="With players" icon="backpack" hint="Inventory and backpacks"><x-number :value="$result['places']['equipment']" /></x-admin.kpi>
            <x-admin.kpi label="Guardadas" icon="warehouse" :hint="'Depot '.App\Support\DisplayNumber::format($result['places']['depot']).' · Stash '.App\Support\DisplayNumber::format($result['places']['stash'])">
                <x-number :value="$result['places']['depot'] + $result['places']['inbox'] + $result['places']['stash']" />
            </x-admin.kpi>
        </div>

        <x-admin.card :title="$item['name']" icon="package-search" flush>
            <x-slot:toolbar>
                <span class="text-[11px] text-muted">Item {{ implode(', ', array_map(fn ($id) => '#'.$id, array_slice($item['ids'], 0, 6))) }}{{ count($item['ids']) > 6 ? '…' : '' }}</span>
            </x-slot:toolbar>

            @if (! $result['holders'])
                <x-admin.empty icon="package-x">No character has this item.</x-admin.empty>
            @else
                <x-table scroll class="min-w-max">
                    <thead>
                        <tr>
                            <th>Character</th>
                            @foreach ($places as $label)
                                <th class="text-right">{{ $label }}</th>
                            @endforeach
                            <th class="text-right">Total</th>
                            <th><span class="sr-only">Account</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($result['holders'] as $holder)
                            <tr>
                                <td>
                                    <x-character.link :name="$holder['name']" external class="font-semibold" />
                                    <x-character.summary :vocation="$holder['vocation']" :level="$holder['level']" class="block text-[10px] text-muted" />
                                </td>
                                @foreach (array_keys($places) as $place)
                                    <td class="text-right">
                                        @if ($holder['places'][$place] ?? 0)
                                            <x-number :value="$holder['places'][$place]" />
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-right font-semibold"><x-number :value="$holder['total']" /></td>
                                <td class="text-right">
                                    <x-button :href="route('admin.players.show', $holder['account_id'])" size="sm" variant="secondary" icon="user-search">Account {{ $holder['account_id'] }}</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif

            <x-slot:footer>
                <p class="text-[11px] text-muted">
                    @if ($result['characters'] > count($result['holders']))
                        Showing the {{ count($result['holders']) }} characters with more units, from <x-number :value="$result['characters']" />.
                    @endif
                    The numbers are from the last save of the game: what the character did after entering still does not appear. Items that are on the ground or in houses do not enter. In items with loads, counts the number of loads.
                </p>
            </x-slot:footer>
        </x-admin.card>
    @endif
@endsection
