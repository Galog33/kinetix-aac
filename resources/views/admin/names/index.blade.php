@extends('layouts.admin')

@section('title', __('Nomes proibidos'))

@section('header')
    <x-admin.page-header title="{{ __('Nomes proibidos') }}" :crumbs="[__('Jogadores') => null]"
        description="{{ __('Termos que não podem aparecer em nomes de personagem e de guilda: no site, no client e nas trocas de nome. Maiúsculas e espaços repetidos não contam. Nomes que já existem não mudam sozinhos.') }}" />
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-3 lg:grid-cols-[3fr_2fr]">
        <x-admin.card :title="__('Proibir um termo')" icon="shield-ban">
            <form method="POST" action="{{ route('admin.names.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-field name="term" :label="__('Termo')" mark="required" minlength="2" maxlength="30" required :placeholder="__('Ex.: gm, admin, Rook Sample')"
                        hint="{{ __('Letras sem acento, números e espaços.') }}" />
                    <x-field name="reason" label="{{ __('Motivo') }}" mark="optional" maxlength="120" placeholder="{{ __('Ex.: Finge ser da equipe') }}" />
                </div>
                <fieldset>
                    <x-form.label mark="required">{{ __('Como comparar') }}</x-form.label>
                    <div class="grid grid-cols-1 gap-2 2xl:grid-cols-3">
                        @foreach ($matches as $value => [$title, $description, $example])
                            <x-form.choice name="match" :value="$value" :title="$title" :description="$description.' '.$example" :checked="$value === 'word'" />
                        @endforeach
                    </div>
                    <x-form.error name="match" />
                </fieldset>
                <div class="flex justify-end">
                    <x-button size="sm" icon="plus">{{ __('Proibir') }}</x-button>
                </div>
            </form>
        </x-admin.card>

        <x-admin.card title="{{ __('Testar um nome') }}" icon="flask-conical">
            <form method="GET" action="{{ route('admin.names') }}" class="flex gap-2">
                <x-input name="test" :value="$test" maxlength="30" :placeholder="__('Ex.: Gm Lucas')" aria-label="{{ __('Nome para testar') }}" class="min-w-0 flex-1" />
                <x-button variant="secondary" size="sm" icon="search">{{ __('Testar') }}</x-button>
            </form>
            @if ($test !== '')
                @if ($testMatch)
                    <x-alert type="error" icon="ban" class="mt-3">
                        "{{ $test }}{{ __('" é bloqueado por "') }}{{ $testMatch['term'] }}" ({{ $matches[$testMatch['match']][0] ?? $testMatch['match'] }}){{ $testMatch['reason'] ? ': '.$testMatch['reason'] : '' }}.
                    </x-alert>
                @else
                    <x-alert icon="circle-check" class="mt-3">"{{ $test }}{{ __('" não bate com nenhum termo da lista.') }}</x-alert>
                @endif
            @endif
            <p class="mt-3 text-[11px] text-muted">{{ __('O teste olha só esta lista. O nome ainda precisa seguir as outras regras (letras, até 3 palavras, não estar em uso).') }}</p>
        </x-admin.card>
    </div>

    @if ($rule)
        <x-admin.card :title="__('Já usam nomes com “:term”', ['term' => $rule->term])" icon="users" flush>
            <x-slot:actions>
                <x-button variant="secondary" size="sm" icon="x" :href="route('admin.names')">{{ __('Fechar') }}</x-button>
            </x-slot:actions>
            @if ($existing->isEmpty())
                <x-admin.empty icon="circle-check">{{ __('Nenhum personagem usa um nome que esta regra bloquearia.') }}</x-admin.empty>
            @else
                <x-table scroll>
                    <thead><tr><th>{{ __('Personagem') }}</th><th>Level</th><th><span class="sr-only">{{ __('Ações') }}</span></th></tr></thead>
                    <tbody>
                        @foreach ($existing as $player)
                            <tr>
                                <td><x-character.link :name="$player->name" /></td>
                                <td><x-number :value="$player->level" /></td>
                                <td class="text-right">
                                    <x-button variant="secondary" size="sm" icon="pencil-line"
                                        :href="route('admin.players.show', ['account' => $player->account_id, 'tab' => 'requirements', 'type' => 'rename_character', 'player' => $player->id])">{{ __('Pedir troca de nome') }}</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
            <x-slot:footer><p class="text-[11px] text-muted">{{ __('A regra só vale para nomes novos. Para estes, peça a troca (o jogador escolhe outro nome, com prazo) ou dê namelock pela conta.') }}</p></x-slot:footer>
        </x-admin.card>
    @endif

    <x-admin.card :title="__('Lista (:total)', ['total' => $total])" icon="list" flush>
        <x-slot:toolbar>
            <x-search-bar :action="route('admin.names')" :value="$search" placeholder="{{ __('Buscar termo') }}" />
        </x-slot:toolbar>
        @if ($rules->isEmpty())
            <x-admin.empty icon="shield-ban">{{ $search !== '' ? __('Nenhum termo encontrado.') : __('Nenhum nome proibido ainda.') }}</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>{{ __('Termo') }}</th><th>{{ __('Comparar') }}</th><th>{{ __('Motivo') }}</th><th>{{ __('Por') }}</th><th><span class="sr-only">{{ __('Ações') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($rules as $item)
                        <tr>
                            <td class="font-semibold">{{ $item->term }}</td>
                            <td><x-badge variant="neutral" soft>{{ $item->matchLabel() }}</x-badge></td>
                            <td class="max-w-xs whitespace-normal text-muted">{{ $item->reason ?? '—' }}</td>
                            <td class="whitespace-nowrap text-[11px]">{{ $item->author?->name ?? '—' }} · <x-date :value="$item->created_at" format="date" /></td>
                            <td>
                                <span class="flex justify-end gap-1.5">
                                    <x-button variant="secondary" size="sm" icon="users" :href="route('admin.names', ['rule' => $item->id])">{{ __('Quem já usa') }}</x-button>
                                    <form method="POST" action="{{ route('admin.names.destroy', $item) }}" data-confirm="{{ __('Tirar ":term" da lista? Nomes com ele voltam a ser aceitos.', ['term' => $item->term]) }}">
                                        @csrf @method('DELETE')
                                        <x-button variant="danger" size="sm" icon="trash-2" :aria-label="__('Retirar')" :data-tooltip="__('Retirar da lista')" />
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($rules->hasPages())
            <x-slot:footer><x-pagination :paginator="$rules" label="{{ __('Páginas de nomes proibidos') }}" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
