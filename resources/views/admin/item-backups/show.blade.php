@extends('layouts.admin')

@section('title', 'Compare items from '.$character->name)

@section('header')
    <x-admin.page-header title="Cópia de {{ $copy->taken_at->format('d/m/Y H:i') }}"
        :crumbs="['Jogadores' => null, 'Account '.$accountModel->id => route('admin.players.show', ['account' => $accountModel->id, 'tab' => 'characters']), 'Items from '.$character->name => route('admin.players.items', [$accountModel->id, $character->id])]"
        description="O que {{ $character->name }} tinha nesta cópia e não tem mais." />
@endsection

@section('content')
    <x-alert error="items" />
    <x-alert error="amounts.*" />

    @if (! $missing)
        <x-admin.card><x-admin.empty icon="package-check">Nothing missing: everything in the copy continues with the character.</x-admin.empty></x-admin.card>
    @else
        <x-alert type="warning" icon="copy" title="Check before returning">
            The list shows what came out, not why. The character may have sold, exchanged, used or saved the item at home.
            If the item is with another player, return creates a second copy. See who has the item under "Who has".
        </x-alert>
        @if ($canRestore && $blocked)
            <x-alert type="warning" icon="lock" title="Can't return items now">{{ $blocked }}</x-alert>
        @endif

        <form method="POST" action="{{ route('admin.players.items.restore', [$accountModel->id, $character->id, $copy->id]) }}" class="space-y-3"
            data-confirm="Colocar os itens marcados na caixa de entrada de {{ $character->name }}? Dá para desfazer até o jogador entrar." data-confirm-button="Devolver">
            @csrf
            <x-admin.card title="What's missing" icon="package-x" flush>
                <x-table scroll>
                    <thead><tr><th>Item</th><th class="text-right">Falta</th>@if ($canRestore)<th>Devolver</th>@endif<th><span class="sr-only">Quem tem</span></th></tr></thead>
                    <tbody>
                        @foreach ($missing as $item)
                            <tr>
                                <td>
                                    @if ($canRestore && ! $blocked && $item['available'])
                                        <x-checkbox name="items[{{ $item['key'] }}]" :checked="(bool) old('items.'.$item['key'])">{{ $item['name'] }}</x-checkbox>
                                    @else
                                        {{ $item['name'] }}
                                    @endif
                                    <span class="block text-[11px] text-muted">Estava em: {{ $item['place'] }}</span>
                                    @if ($places = $elsewhere[$item['id']] ?? [])
                                        <x-badge variant="warning" soft icon="triangle-alert">Also: {{ implode(', ', $places) }}</x-badge>
                                    @endif
                                </td>
                                <td class="text-right"><x-number :value="$item['missing']" /></td>
                                @if ($canRestore)
                                    <td>
                                        @if (! $item['available'])
                                            <span class="text-muted">Already returned</span>
                                        @elseif ($item['stack'] && ! $blocked)
                                            <x-input type="number" name="amounts[{{ $item['key'] }}]" :value="old('amounts.'.$item['key'], $item['available'])" min="1" :max="$item['available']" class="w-24" aria-label="Quantidade de {{ $item['name'] }}" />
                                        @else
                                            <x-number :value="$item['available']" />
                                        @endif
                                    </td>
                                @endif
                                <td class="text-right"><x-button :href="route('admin.items', ['q' => $item['id']])" size="sm" variant="secondary" icon="search">Quem tem</x-button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
                <x-slot:footer>
                    <p class="text-[11px] text-muted">
                        The comparison uses the last save of the game. Charms, tier and loads return as they were in the copy. Backpacks return empty: what was inside appears in separate lines. Store items do not enter.
                    </p>
                </x-slot:footer>
            </x-admin.card>

            @if ($canRestore && ! $blocked)
                <x-admin.card title="Return Items" icon="package-plus">
                    <div class="space-y-2">
                        <x-field name="reason" label="Reason" mark="required" required minlength="5" maxlength="255" placeholder="Ex.: Ticket #123, account hacked" hint="Fica no log de auditoria." />
                        <p class="text-xs text-muted">Marked items are added to the inbox. Nothing the character has today changes, and the site copies the current state before.</p>
                        <div class="flex justify-end"><x-button icon="package-plus">Return Items</x-button></div>
                    </div>
                </x-admin.card>
            @endif
        </form>
    @endif
@endsection
