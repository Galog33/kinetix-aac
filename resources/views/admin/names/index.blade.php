@extends('layouts.admin')

@section('title', 'Forbidden Names')

@section('header')
    <x-admin.page-header title="Forbidden Names" :crumbs="['Jogadores' => null]"
        description="Terms that cannot appear in character and guild names: on the site, in the client and in name changes. Repeated uppercases and spaces do not count. Names that already exist do not change on their own." />
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-3 lg:grid-cols-[3fr_2fr]">
        <x-admin.card title="Proibir um termo" icon="shield-ban">
            <form method="POST" action="{{ route('admin.names.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-field name="term" label="Termo" mark="required" minlength="2" maxlength="30" required placeholder="Ex.: gm, admin, Rook Sample"
                        hint="Letters without accents, numbers and spaces." />
                    <x-field name="reason" label="Reason" mark="optional" maxlength="120" placeholder="Ex.: Pretends to be of the staff" />
                </div>
                <fieldset>
                    <x-form.label mark="required">How to compare</x-form.label>
                    <div class="grid grid-cols-1 gap-2 2xl:grid-cols-3">
                        @foreach ($matches as $value => [$title, $description, $example])
                            <x-form.choice name="match" :value="$value" :title="$title" :description="$description.' '.$example" :checked="$value === 'word'" />
                        @endforeach
                    </div>
                    <x-form.error name="match" />
                </fieldset>
                <div class="flex justify-end">
                    <x-button size="sm" icon="plus">Proibir</x-button>
                </div>
            </form>
        </x-admin.card>

        <x-admin.card title="Test a name" icon="flask-conical">
            <form method="GET" action="{{ route('admin.names') }}" class="flex gap-2">
                <x-input name="test" :value="$test" maxlength="30" placeholder="Ex.: Gm Lucas" aria-label="Name to test" class="min-w-0 flex-1" />
                <x-button variant="secondary" size="sm" icon="search">Testar</x-button>
            </form>
            @if ($test !== '')
                @if ($testMatch)
                    <x-alert type="error" icon="ban" class="mt-3">
                        "{{ $test }}" is blocked by "{{ $testMatch['term'] }}" ({{ $matches[$testMatch['match']][0] ?? $testMatch['match'] }}){{ $testMatch['reason'] ? ': '.$testMatch['reason'] : '' }}.
                    </x-alert>
                @else
                    <x-alert icon="circle-check" class="mt-3">"{{ $test }}" does not match any term on the list.</x-alert>
                @endif
            @endif
            <p class="mt-3 text-[11px] text-muted">The test looks at this list. The name still needs to follow the other rules (letters, up to 3 words, not in use).</p>
        </x-admin.card>
    </div>

    @if ($rule)
        <x-admin.card :title="'They already use names with “'.$rule->term.'”'" icon="users" flush>
            <x-slot:actions>
                <x-button variant="secondary" size="sm" icon="x" :href="route('admin.names')">Close</x-button>
            </x-slot:actions>
            @if ($existing->isEmpty())
                <x-admin.empty icon="circle-check">No character uses a name that this rule would block.</x-admin.empty>
            @else
                <x-table scroll>
                    <thead><tr><th>Character</th><th>Level</th><th><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($existing as $player)
                            <tr>
                                <td><x-character.link :name="$player->name" /></td>
                                <td><x-number :value="$player->level" /></td>
                                <td class="text-right">
                                    <x-button variant="secondary" size="sm" icon="pencil-line"
                                        :href="route('admin.players.show', ['account' => $player->account_id, 'tab' => 'requirements', 'type' => 'rename_character', 'player' => $player->id])">Ask for a name change</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
            <x-slot:footer><p class="text-[11px] text-muted">The rule only applies to new names. For these, ask for the exchange (the player chooses another name, with a deadline) or namelock for the account.</p></x-slot:footer>
        </x-admin.card>
    @endif

    <x-admin.card :title="'List ('.$total.')'" icon="list" flush>
        <x-slot:toolbar>
            <x-search-bar :action="route('admin.names')" :value="$search" placeholder="Search term" />
        </x-slot:toolbar>
        @if ($rules->isEmpty())
            <x-admin.empty icon="shield-ban">{{ $search !== '' ? 'No term found.' : 'No forbidden names yet.' }}</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Termo</th><th>Comparar</th><th>Reason</th><th>Por</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($rules as $item)
                        <tr>
                            <td class="font-semibold">{{ $item->term }}</td>
                            <td><x-badge variant="neutral" soft>{{ $item->matchLabel() }}</x-badge></td>
                            <td class="max-w-xs whitespace-normal text-muted">{{ $item->reason ?? '—' }}</td>
                            <td class="whitespace-nowrap text-[11px]">{{ $item->author?->name ?? '—' }} · <x-date :value="$item->created_at" format="date" /></td>
                            <td>
                                <span class="flex justify-end gap-1.5">
                                    <x-button variant="secondary" size="sm" icon="users" :href="route('admin.names', ['rule' => $item->id])">Who already uses</x-button>
                                    <form method="POST" action="{{ route('admin.names.destroy', $item) }}" data-confirm="Tirar &quot;{{ $item->term }}&quot; da lista? Nomes com ele voltam a ser aceitos.">
                                        @csrf @method('DELETE')
                                        <x-button variant="danger" size="sm" icon="trash-2" aria-label="Retirar" data-tooltip="Retirar da lista" />
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($rules->hasPages())
            <x-slot:footer><x-pagination :paginator="$rules" label="Forbidden Name Pages" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
