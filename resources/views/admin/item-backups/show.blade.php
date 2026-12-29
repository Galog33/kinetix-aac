@extends('layouts.admin')

@section('title', __('Comparar itens de').' '.$character->name)

@section('header')
    <x-admin.page-header :title="__('Cópia de :taken_at', ['taken_at' => $copy->taken_at->format('d/m/Y H:i')])"
        :crumbs="[__('Jogadores') => null, __('Conta').' '.$accountModel->id => route('admin.players.show', ['account' => $accountModel->id, 'tab' => 'characters']), __('Itens de').' '.$character->name => route('admin.players.items', [$accountModel->id, $character->id])]"
        :description="__('O que :name tinha nesta cópia e não tem mais.', ['name' => $character->name])" />
@endsection

@section('content')
    <x-alert error="items" />
    <x-alert error="amounts.*" />

    @if (! $missing)
        <x-admin.card><x-admin.empty icon="package-check">{{ __('Nada falta: tudo o que estava na cópia continua com o personagem.') }}</x-admin.empty></x-admin.card>
    @else
        <x-alert type="warning" icon="copy" title="{{ __('Confira antes de devolver') }}">
            {{ __('A lista mostra o que saiu, não o motivo. O personagem pode ter vendido, trocado, usado ou guardado o item em casa.') }}
            {{ __('Se o item estiver com outro jogador, devolver cria uma segunda cópia. Veja quem tem o item em "Quem tem".') }}
        </x-alert>
        @if ($canRestore && $blocked)
            <x-alert type="warning" icon="lock" title="{{ __('Não dá para devolver itens agora') }}">{{ $blocked }}</x-alert>
        @endif

        <form method="POST" action="{{ route('admin.players.items.restore', [$accountModel->id, $character->id, $copy->id]) }}" class="space-y-3"
            data-confirm="{{ __('Colocar os itens marcados na caixa de entrada de :name? Dá para desfazer até o jogador entrar.', ['name' => $character->name]) }}" data-confirm-button="{{ __('Devolver') }}">
            @csrf
            <x-admin.card title="{{ __('O que falta') }}" icon="package-x" flush>
                <x-table scroll>
                    <thead><tr><th>Item</th><th class="text-right">{{ __('Falta') }}</th>@if ($canRestore)<th>{{ __('Devolver') }}</th>@endif<th><span class="sr-only">{{ __('Quem tem') }}</span></th></tr></thead>
                    <tbody>
                        @foreach ($missing as $item)
                            <tr>
                                <td>
                                    @if ($canRestore && ! $blocked && $item['available'])
                                        <x-checkbox name="items[{{ $item['key'] }}]" :checked="(bool) old('items.'.$item['key'])">{{ $item['name'] }}</x-checkbox>
                                    @else
                                        {{ $item['name'] }}
                                    @endif
                                    <span class="block text-[11px] text-muted">{{ __('Estava em:') }} {{ $item['place'] }}</span>
                                    @if ($places = $elsewhere[$item['id']] ?? [])
                                        <x-badge variant="warning" soft icon="triangle-alert">{{ __('Também:') }} {{ implode(', ', $places) }}</x-badge>
                                    @endif
                                </td>
                                <td class="text-right"><x-number :value="$item['missing']" /></td>
                                @if ($canRestore)
                                    <td>
                                        @if (! $item['available'])
                                            <span class="text-muted">{{ __('Já devolvido') }}</span>
                                        @elseif ($item['stack'] && ! $blocked)
                                            <x-input type="number" name="amounts[{{ $item['key'] }}]" :value="old('amounts.'.$item['key'], $item['available'])" min="1" :max="$item['available']" class="w-24" :aria-label="__('Quantidade de :item', ['item' => $item['name']])" />
                                        @else
                                            <x-number :value="$item['available']" />
                                        @endif
                                    </td>
                                @endif
                                <td class="text-right"><x-button :href="route('admin.items', ['q' => $item['id']])" size="sm" variant="secondary" icon="search">{{ __('Quem tem') }}</x-button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
                <x-slot:footer>
                    <p class="text-[11px] text-muted">
                        {{ __('A comparação usa o último save do jogo. Encantos, tier e cargas voltam como estavam na cópia. Mochilas voltam vazias: o que estava dentro aparece em linhas separadas. Itens da Store não entram.') }}
                    </p>
                </x-slot:footer>
            </x-admin.card>

            @if ($canRestore && ! $blocked)
                <x-admin.card title="{{ __('Devolver itens') }}" icon="package-plus">
                    <div class="space-y-2">
                        <x-field name="reason" label="{{ __('Motivo') }}" mark="required" required minlength="5" maxlength="255" placeholder="{{ __('Ex.: Ticket #123, conta invadida') }}" :hint="__('Fica no log de auditoria.')" />
                        <p class="text-xs text-muted">{{ __('Os itens marcados são somados na caixa de entrada. Nada do que o personagem tem hoje muda, e o site copia o estado atual antes.') }}</p>
                        <div class="flex justify-end"><x-button icon="package-plus">{{ __('Devolver itens') }}</x-button></div>
                    </div>
                </x-admin.card>
            @endif
        </form>
    @endif
@endsection
