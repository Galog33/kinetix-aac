@extends('layouts.admin')

@section('title', $account['name'])

@section('header')
    <x-admin.page-header :title="$account['name']" :crumbs="[__('Jogadores') => null, __('Contas') => route('admin.players')]">
        <x-slot:badges>
            @if ($ban)<x-badge variant="danger" icon="gavel">{{ __('Banida') }}</x-badge>@endif
            @if ($freeze)<x-badge :variant="$freeze->blocksGame() ? 'danger' : 'warning'" icon="snowflake">{{ __('Congelada') }} · {{ $freeze->levelLabel() }}</x-badge>@endif
            @if ($account['vip_days'] > 0)<x-badge variant="gold" soft icon="crown">VIP {{ $account['vip_days'] }} {{ __('dias') }}</x-badge>@endif
            @if ($account['staff'])<x-badge variant="info" soft>{{ $account['staff']->role->label() }}</x-badge>@endif
            @if ($characters->contains('online', true))<x-badge variant="success" soft icon="wifi">Online</x-badge>@endif
        </x-slot:badges>
        <x-slot:actions>
            @can('audit.view')
                <x-button variant="secondary" size="sm" :href="route('admin.audit', ['target' => 'account:'.$account['id']])" icon="history">{{ __('Histórico no log') }}</x-button>
            @endcan
            @if ($canModerate && ! $freeze)
                <x-button variant="secondary" size="sm" :href="route('admin.players.show', ['account' => $account['id'], 'tab' => 'security']).'#congelar'" icon="snowflake">{{ __('Congelar conta') }}</x-button>
            @endif
            @if ($canModerate && ! $ban && ! $account['staff'])
                <x-button variant="danger" size="sm" :href="route('admin.players.show', ['account' => $account['id'], 'tab' => 'security']).'#banir'" icon="gavel">{{ __('Banir conta') }}</x-button>
            @endif
            @if ($canAdjustCoins)
                <x-button size="sm" :href="route('admin.players.show', ['account' => $account['id'], 'tab' => 'coins'])" icon="coins">{{ __('Ajustar coins') }}</x-button>
            @endif
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="hash">{{ __('Conta') }} {{ $account['id'] }}</x-admin.meta>
            <x-admin.meta icon="users"><strong>{{ $counts['characters'] }}</strong> {{ __('personagens') }}</x-admin.meta>
            <x-admin.meta><x-coin :size="14" /><strong><x-number :value="$account['coins_transferable']" /></strong></x-admin.meta>
            <x-admin.meta><x-coin :size="14" :transferable="false" /><strong><x-number :value="$account['coins']" /></strong></x-admin.meta>
            <x-admin.meta icon="receipt">{{ $paid }} {{ __('pagos') }}</x-admin.meta>
            <x-admin.meta icon="calendar">{{ __('Criada em') }} <x-date :value="$account['created']" format="date" empty="—" /></x-admin.meta>
        </x-slot:meta>
        <x-slot:tabs><x-admin.tabs :tabs="$tabs" :current="$tab" label="{{ __('Seções da conta') }}" /></x-slot:tabs>
    </x-admin.page-header>
@endsection

@section('content')
    @if ($ban)
        <x-alert type="error" icon="gavel" title="{{ __('Conta banida') }}">
            {{ $ban->reason }} {{ __('— desde') }} <x-date :value="$ban->banned_at" empty="—" />, @if ($ban->until){{ __('até') }} <x-date :value="$ban->until" />@else{{ __('permanente') }}@endif. {{ __('Banida por') }} {{ $ban->by }}.
            @if ($canModerate)
                <form method="POST" action="{{ route('admin.players.unban', $account['id']) }}" class="mt-2 flex flex-wrap items-center gap-1.5"
                    data-confirm="{{ __('Retirar o banimento? A conta volta a entrar no jogo na hora.') }}">
                    @csrf
                    <x-input name="unban_reason" maxlength="255" required placeholder="{{ __('Por que o banimento foi retirado') }}" aria-label="{{ __('Motivo para retirar o banimento') }}" class="w-72" />
                    <x-button variant="secondary" size="sm" icon="lock-open">{{ __('Retirar banimento') }}</x-button>
                </form>
                <x-form.error name="unban_reason" />
            @endif
        </x-alert>
    @endif

    @if ($freeze)
        <x-alert :type="$freeze->isDueForReview() ? 'error' : 'warning'" icon="snowflake" :title="__('Conta congelada para análise (:levellabel)', ['levellabel' => $freeze->levelLabel()])">
            <p>{{ $freeze->reason }}</p>
            <p class="mt-1 text-[11px]">
                {{ $freeze->levelDescription() }} {{ __('Congelada em') }} <x-date :value="$freeze->created_at" empty="—" /> {{ __('por') }} {{ $freeze->frozenBy?->name ?? '—' }}.
                {{ __('Revisar até') }} <strong><x-date :value="$freeze->review_at" format="date" /></strong>@if ($freeze->isDueForReview()) {{ __('(vencido)') }}@endif.
                @if ($freeze->ticket_id)
                    @can('tickets.reply')
                        {{ __('Conversa com o jogador no') }} <a href="{{ route('admin.tickets.show', $freeze->ticket_id) }}" class="rt-link">ticket #{{ $freeze->ticket_id }}</a>.
                    @endcan
                @endif
            </p>
            @if ($canModerate)
                <form method="POST" action="{{ route('admin.freezes.lift', $freeze) }}" class="mt-2 flex flex-wrap items-center gap-1.5"
                    data-confirm="{{ __('Liberar a conta? O jogador é avisado no ticket e o ticket é fechado.') }}">
                    @csrf
                    <x-input name="lift_reason" maxlength="255" required placeholder="{{ __('Conclusão da análise (só a equipe vê)') }}" aria-label="{{ __('Motivo da liberação') }}" class="w-72" />
                    <x-button variant="success" size="sm" icon="lock-open">{{ __('Liberar conta') }}</x-button>
                </form>
                <x-form.error name="lift_reason" />
            @endif
        </x-alert>
    @endif

    @if ($loginAlerts->isNotEmpty())
        <x-alert :type="$loginAlerts->contains('severity', 'danger') ? 'error' : 'warning'" icon="shield-alert" title="{{ __('Login suspeito nesta conta') }}">
            <ul class="mt-1 space-y-0.5">
                @foreach ($loginAlerts as $alert)
                    <li>{{ $alert->title }} · <x-date :value="$alert->created_at" /></li>
                @endforeach
            </ul>
            <p class="mt-1 text-[11px]">
                {{ __('Confira os IPs em') }} <a href="{{ route('admin.players.show', ['account' => $account['id'], 'tab' => 'history', 'kind' => 'access']) }}" class="rt-link">{{ __('Histórico › Acessos') }}</a>.
                @can('payments.view'){{ __('O alerta é encerrado no') }} <a href="{{ route('admin.fraud') }}" class="rt-link">{{ __('Antifraude') }}</a>.@endcan
            </p>
        </x-alert>
    @endif

    @if ($pinnedNotes->isNotEmpty())
        <x-alert type="info" icon="pin" title="{{ __('Notas fixadas da equipe') }}">
            <div class="mt-1 space-y-1.5">
                @foreach ($pinnedNotes as $note)
                    <x-admin.note :note="$note" />
                @endforeach
            </div>
        </x-alert>
    @endif

    @switch($tab)
        @case('overview')
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <x-admin.card title="{{ __('Notas da equipe') }}" icon="notebook-pen" class="self-start">
                    <x-slot:toolbar><span class="text-[11px] text-muted">{{ __('Só a equipe vê. Fixadas aparecem no topo da ficha e nos tickets da conta.') }}</span></x-slot:toolbar>
                    <form method="POST" action="{{ route('admin.players.notes.store', $account['id']) }}" class="mb-3 space-y-2">
                        @csrf
                        <x-textarea name="body" rows="2" maxlength="2000" required placeholder="{{ __('Ex.: Jogador avisado no ticket #120 sobre linguagem. Próxima vez, banimento.') }}" aria-label="{{ __('Nova nota') }}" />
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-checkbox name="pinned">{{ __('Fixar no topo') }}</x-checkbox>
                            <x-button size="sm" icon="notebook-pen">{{ __('Salvar nota') }}</x-button>
                        </div>
                    </form>
                    @if ($notes->isEmpty())
                        <x-admin.empty icon="notebook-pen">{{ __('Nenhuma nota sobre esta conta.') }}</x-admin.empty>
                    @else
                        <div class="space-y-2">
                            @foreach ($notes as $note)
                                <x-admin.note :note="$note">
                                    <form method="POST" action="{{ route('admin.notes.pin', $note) }}">
                                        @csrf
                                        <x-button variant="secondary" size="sm" :icon="$note->pinned ? 'pin-off' : 'pin'">{{ $note->pinned ? __('Desafixar') : __('Fixar') }}</x-button>
                                    </form>
                                    @if ($note->canBeDeletedBy(auth()->user()))
                                        <form method="POST" action="{{ route('admin.notes.destroy', $note) }}" data-confirm="{{ __('Apagar esta nota?') }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-button variant="secondary" size="sm" icon="trash-2" :aria-label="__('Apagar nota')" />
                                        </form>
                                    @endif
                                </x-admin.note>
                            @endforeach
                        </div>
                    @endif
                </x-admin.card>

                <x-admin.card title="{{ __('Histórico disciplinar') }}" icon="scale" flush class="self-start">
                    @if ($canModerate)
                        <x-slot:actions>
                            <x-button variant="secondary" size="sm" icon="triangle-alert"
                                :href="route('admin.players.show', ['account' => $account['id'], 'tab' => 'requirements', 'type' => 'acknowledge_warning'])">{{ __('Advertir') }}</x-button>
                        </x-slot:actions>
                    @endif
                    @if ($timeline->isEmpty())
                        <x-admin.empty icon="scale">{{ __('Nenhuma advertência ou punição. Conta limpa.') }}</x-admin.empty>
                    @else
                        <x-timeline label="{{ __('Histórico disciplinar') }}" class="p-3">
                            @foreach ($timeline as $item)
                                <x-timeline.item :title="$item->title" :icon="$item->icon" :variant="$item->variant" :date="$item->date" :by="$item->by">{{ $item->detail ? str($item->detail)->limit(300) : '' }}</x-timeline.item>
                            @endforeach
                        </x-timeline>
                    @endif
                </x-admin.card>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <x-admin.card title="{{ __('Conta') }}" icon="user-round" flush>
                    <x-table variant="info">
                        <tbody>
                            <tr><th>{{ __('Número') }}</th><td>{{ $account['id'] }}</td></tr>
                            <tr><th>{{ __('Nome') }}</th><td>{{ $account['name'] }}</td></tr>
                            <tr><th>{{ __('E-mail') }}</th><td class="break-all">{{ $account['email'] ?: '—' }}</td></tr>
                            <tr><th>{{ __('Tipo no jogo') }}</th><td>{{ $account['type'] }}</td></tr>
                            <tr><th>{{ __('Criada em') }}</th><td><x-date :value="$account['created']" empty="—" /></td></tr>
                            <tr><th>{{ __('Último login no site') }}</th><td><x-date :value="$account['web_login']" empty="—" /></td></tr>
                            <tr><th>{{ __('Dias de VIP') }}</th><td>{{ $account['vip_days'] }}</td></tr>
                        </tbody>
                    </x-table>
                </x-admin.card>

                <x-admin.card title="{{ __('Segurança') }}" icon="shield-check" flush>
                    <x-table variant="info">
                        <tbody>
                            <tr>
                                <th>{{ __('Verificação em duas etapas') }}</th>
                                <td>
                                    @if ($account['two_factor'])
                                        <x-badge variant="success" soft>{{ $account['two_factor'] === 'app' ? __('App autenticador') : 'E-mail' }}</x-badge>
                                    @else
                                        <x-badge variant="warning" soft>{{ __('Desligada') }}</x-badge>
                                    @endif
                                </td>
                            </tr>
                            <tr><th>{{ __('Situação') }}</th><td>@if ($ban)<x-badge variant="danger" soft>{{ __('Banida') }}</x-badge>@elseif ($freeze)<x-badge variant="warning" soft>{{ __('Em análise') }}</x-badge>@else<x-badge variant="success" soft>{{ __('Sem banimento') }}</x-badge>@endif</td></tr>
                            <tr><th>{{ __('Banimentos anteriores') }}</th><td>{{ $banHistory->count() }}</td></tr>
                            <tr><th>{{ __('Contas com o mesmo IP') }}</th><td>{{ $sharedIp->pluck('account_id')->unique()->count() }}</td></tr>
                            <tr><th>{{ __('Equipe do site') }}</th><td>{{ $account['staff'] ? $account['staff']->role->label() : __('Não') }}</td></tr>
                        </tbody>
                    </x-table>
                </x-admin.card>
            </div>

            <x-admin.card title="{{ __('Ações da equipe nesta conta') }}" icon="scroll-text" flush>
                @if ($staffActions->isEmpty())
                    <x-admin.empty icon="scroll-text">{{ __('A equipe ainda não mexeu nesta conta.') }}</x-admin.empty>
                @else
                    <x-admin.audit-table :logs="$staffActions" />
                @endif
            </x-admin.card>
            @break

        @case('characters')
            <x-admin.card flush>
                @if ($characters->isEmpty())
                    <x-admin.empty icon="users">{{ __('A conta não tem personagens.') }}</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead>
                            <tr>
                                <th>{{ __('Nome') }}</th>
                                <th class="text-right">{{ __('Nível') }}</th>
                                <th>{{ __('Vocação') }}</th>
                                <th>{{ __('Grupo') }}</th>
                                <th>{{ __('Último login') }}</th>
                                <th>{{ __('Último IP') }}</th>
                                <th class="text-right">{{ __('Banco') }}</th>
                                <th>{{ __('Situação') }}</th>
                                <th><span class="sr-only">{{ __('Itens') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($characters as $c)
                                <tr>
                                    <td><x-character.link :name="$c->name" class="font-semibold" external /></td>
                                    <td class="text-right">{{ $c->level }}</td>
                                    <td>{{ $c->vocation_name }}</td>
                                    <td>{{ $c->group_name }}</td>
                                    <td class="whitespace-nowrap"><x-date :value="$c->last_login" empty="—" /></td>
                                    <td class="whitespace-nowrap">
                                        @if ($c->ip)
                                            <a href="{{ route('admin.players', ['q' => $c->ip]) }}" class="rt-link" title="{{ __('Contas que entraram por este IP') }}">{{ $c->ip }}</a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-right"><x-number :value="$c->balance" /></td>
                                    <td class="whitespace-nowrap">
                                        @if ($c->deletion)<x-badge variant="danger" soft>{{ __('Excluído') }}</x-badge>
                                        @elseif ($c->online)<x-badge variant="success" soft>Online</x-badge>
                                        @else<span class="text-muted">Offline</span>@endif
                                    </td>
                                    <td class="text-right">
                                        <x-button :href="route('admin.players.items', [$account['id'], $c->id])" size="sm" variant="secondary" icon="backpack">{{ __('Itens') }}</x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>
            @break

        @case('history')
            <x-admin.account-timeline :history="$history" :account-id="$account['id']" />
            @break

        @case('payments')
            <x-admin.card flush>
                @if ($payments->isEmpty())
                    <x-admin.empty icon="receipt">{{ __('A conta nunca comprou na loja.') }}</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>#</th><th>{{ __('Data') }}</th><th>{{ __('Produto') }}</th><th class="text-right">{{ __('Valor') }}</th><th>{{ __('Situação') }}</th></tr></thead>
                        <tbody>
                            @foreach ($payments as $order)
                                <tr @if ($canSeePayments) data-href="{{ route('admin.payments.show', $order) }}" class="cursor-pointer" @endif>
                                    <td class="text-muted">
                                        @if ($canSeePayments)<a href="{{ route('admin.payments.show', $order) }}" class="rt-link">{{ $order->id }}</a>@else{{ $order->id }}@endif
                                    </td>
                                    <td class="whitespace-nowrap"><x-date :value="$order->created_at" /></td>
                                    <td>{{ $order->product_name }}</td>
                                    <td class="whitespace-nowrap text-right">{{ App\Support\Shop::money((int) $order->amount, $order->currency) }}</td>
                                    <td><x-shop.order-status :order="$order" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
                @if ($payments->hasPages())
                    <x-slot:footer><x-pagination :paginator="$payments" :label="__('pedidos')" /></x-slot:footer>
                @endif
            </x-admin.card>
            @break

        @case('coins')
            <div @class(['grid grid-cols-1 gap-4', 'xl:grid-cols-[2fr_1fr]' => $canAdjustCoins])>
                <x-admin.card :title="__('Extrato')" icon="list" flush>
                    <x-admin.coin-ledger :rows="$ledger" :show-account="false" />
                    @if ($ledger->hasPages())
                        <x-slot:footer><x-pagination :paginator="$ledger" label="{{ __('movimentações') }}" /></x-slot:footer>
                    @endif
                </x-admin.card>
                @if ($canAdjustCoins)
                    <x-admin.card :title="__('Ajustar coins')" icon="coins" class="self-start">
                        <x-admin.coin-adjust-form :account="$accountModel" />
                    </x-admin.card>
                @endif
            </div>
            @break

        @case('bazaar')
            <x-admin.card title="{{ __('Personagens vendidos') }}" icon="store" flush>
                @if ($sold->isEmpty())
                    <x-admin.empty icon="store">{{ __('A conta nunca colocou um personagem à venda.') }}</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>{{ __('Leilão') }}</th><th>{{ __('Personagem') }}</th><th>{{ __('Situação') }}</th><th class="text-right">{{ __('Lance') }}</th><th>{{ __('Término') }}</th></tr></thead>
                        <tbody>
                            @foreach ($sold as $auction)
                                <tr data-href="{{ route('admin.bazaar.show', $auction->id) }}" class="cursor-pointer">
                                    <td class="text-muted">{{ $auction->id }}</td>
                                    <td><a href="{{ route('admin.bazaar.show', $auction->id) }}" class="rt-link font-semibold">{{ $auction->name }}</a></td>
                                    <td><x-bazaar.status :status="$auction->status" /></td>
                                    <td class="whitespace-nowrap text-right"><x-coin :size="14" /><x-number :value="$auction->bid_value" /></td>
                                    <td class="whitespace-nowrap"><x-date :value="$auction->end_at" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>

            <x-admin.card title="{{ __('Lances dados') }}" icon="gavel" flush>
                @if ($bids->isEmpty())
                    <x-admin.empty icon="gavel">{{ __('A conta nunca deu lance.') }}</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>{{ __('Leilão') }}</th><th>{{ __('Personagem') }}</th><th>{{ __('Situação') }}</th><th class="text-right">{{ __('Lance máximo') }}</th><th class="text-right">{{ __('Reservado') }}</th><th>{{ __('Data') }}</th></tr></thead>
                        <tbody>
                            @foreach ($bids as $bid)
                                <tr data-href="{{ route('admin.bazaar.show', $bid->auction_id) }}" class="cursor-pointer">
                                    <td class="text-muted">{{ $bid->auction_id }}</td>
                                    <td>
                                        <a href="{{ route('admin.bazaar.show', $bid->auction_id) }}" class="rt-link font-semibold">{{ $bid->name }}</a>
                                        @if ($bid->bidder_account_id == $account['id'])<x-badge variant="success" soft class="ml-1">{{ __('Maior lance') }}</x-badge>@endif
                                    </td>
                                    <td><x-bazaar.status :status="$bid->status" /></td>
                                    <td class="whitespace-nowrap text-right"><x-number :value="$bid->bid_limit" /></td>
                                    <td class="whitespace-nowrap text-right"><x-number :value="$bid->reserved" /></td>
                                    <td class="whitespace-nowrap"><x-date :value="$bid->created_at" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>
            @break

        @case('tickets')
            <x-admin.card flush>
                @if ($allTickets->isEmpty())
                    <x-admin.empty icon="life-buoy">{{ __('A conta nunca abriu ticket.') }}</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>#</th><th>{{ __('Data') }}</th><th>{{ __('Assunto') }}</th><th>{{ __('Situação') }}</th></tr></thead>
                        <tbody>
                            @foreach ($allTickets as $t)
                                <tr @can('tickets.reply') data-href="{{ route('admin.tickets.show', $t) }}" class="cursor-pointer" @endcan>
                                    <td class="text-muted">{{ $t->id }}</td>
                                    <td class="whitespace-nowrap"><x-date :value="$t->created_at" /></td>
                                    <td>@can('tickets.reply')<a href="{{ route('admin.tickets.show', $t) }}" class="rt-link">{{ $t->subject }}</a>@else{{ $t->subject }}@endcan</td>
                                    <td><x-ticket.status :ticket="$t" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
                @if ($allTickets->hasPages())
                    <x-slot:footer><x-pagination :paginator="$allTickets" label="tickets" /></x-slot:footer>
                @endif
            </x-admin.card>
            @break

        @case('requirements')
            @if ($canModerate)
                <x-admin.card title="{{ __('Nova pendência') }}" icon="list-plus">
                    <form method="POST" action="{{ route('admin.players.requirements.store', $account['id']) }}" class="space-y-3"
                        data-confirm="{{ __('Criar a pendência? O jogador é avisado por e-mail e na página da conta.') }}">
                        @csrf
                        @if ($prefill['ticket'])<input type="hidden" name="source_ticket_id" value="{{ $prefill['ticket'] }}">@endif
                        <fieldset>
                            <x-form.label mark="required">{{ __('O que o jogador precisa fazer') }}</x-form.label>
                            <div class="grid gap-2 md:grid-cols-3">
                                @foreach ($requirementTypes as $key => [$title, $icon, $consequence])
                                    <x-form.choice name="type" :value="$key" :title="$title" :icon="$icon" :description="__('Se vencer: :consequence', ['consequence' => __($consequence)])" :checked="$prefill['type'] === $key" />
                                @endforeach
                            </div>
                            <x-form.error name="type" />
                        </fieldset>
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <x-form-select name="player_id" label="{{ __('Personagem') }}" :options="$requirementCharacters" :selected="$prefill['player']" placeholder="{{ __('Escolha o personagem') }}"
                                hint="{{ __('Só para a troca de nome.') }}" />
                            <x-form-select name="due_days" label="{{ __('Prazo') }}" :options="$requirementDueDays" selected="3" mark="required" />
                        </div>
                        <x-textarea name="message" label="{{ __('Mensagem para o jogador') }}" mark="required" maxlength="2000" rows="3" required
                            placeholder="{{ __('Ex.: O nome do seu personagem foi denunciado por não seguir as regras de nomes. Escolha um novo nome.') }}"
                            hint="{{ __('Aparece na página de pendências da conta e no e-mail.') }}" />
                        <x-button variant="danger" icon="list-plus">{{ __('Criar pendência') }}</x-button>
                    </form>
                </x-admin.card>
            @endif

            <x-admin.card title="{{ __('Pendências da conta') }}" icon="list-checks" flush>
                @if ($requirements->isEmpty())
                    <x-admin.empty icon="list-checks">{{ __('A equipe nunca pediu nada a esta conta.') }}</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>{{ __('Pendência') }}</th><th>{{ __('Situação') }}</th><th>{{ __('Prazo') }}</th><th>{{ __('Criada') }}</th><th>{{ __('Resultado') }}</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($requirements as $r)
                                <tr>
                                    <td>
                                        <span class="inline-flex items-center gap-1 font-semibold"><x-icon :name="$r->typeIcon()" class="h-3 w-3" />{{ $r->typeLabel() }}</span>
                                        @if ($r->player_name)<span class="block text-[10px] text-muted">{{ $r->player_name }}</span>@endif
                                        <span class="block max-w-xs whitespace-normal text-[10px] text-muted">“{{ str($r->message)->limit(120) }}”</span>
                                    </td>
                                    <td><x-badge :variant="$r->statusVariant()" soft>{{ $r->statusLabel() }}</x-badge></td>
                                    <td class="whitespace-nowrap"><x-date :value="$r->due_at" empty="—" /></td>
                                    <td class="whitespace-nowrap"><x-date :value="$r->created_at" empty="—" /><span class="block text-[10px] text-muted">{{ $r->creator?->name ?? '—' }}@if ($r->source_ticket_id) · ticket #{{ $r->source_ticket_id }}@endif</span></td>
                                    <td class="max-w-xs whitespace-normal text-[11px]">
                                        @if ($r->status === 'cancelled')
                                            {{ __('Cancelada por') }} {{ $r->canceller?->name ?? '—' }} {{ __('em') }} <x-date :value="$r->resolved_at" empty="—" />
                                        @elseif ($r->resolution)
                                            {{ $r->resolution }}<span class="block text-[10px] text-muted"><x-date :value="$r->resolved_at" empty="—" /></span>
                                        @elseif ($r->expired_at)
                                            {{ $r->type === 'rename_character' ? __('Personagem bloqueado por nome (namelock).') : __('Prazo vencido.') }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        @if ($canModerate && $r->isPending())
                                            <form method="POST" action="{{ route('admin.requirements.cancel', $r) }}" data-confirm="{{ __('Cancelar esta pendência?:type', ['type' => $r->expired_at && $r->type === 'rename_character' ? ' '.__('O namelock aplicado por ela é retirado.') : '']) }}">
                                                @csrf
                                                <x-button variant="secondary" size="sm" icon="x">{{ __('Cancelar') }}</x-button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>
            @break

        @case('support')
            @unless ($canSupport)
                <x-alert type="info">{{ $account['staff'] ? __('Contas da equipe não podem ser alteradas por aqui.') : __('Seu cargo não faz ações de suporte nas contas.') }}</x-alert>
            @else
                <x-admin.card title="{{ __('Conta') }}" icon="user-cog">
                    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        <x-admin.support-action :action="route('admin.players.support.sessions', $account['id'])" title="{{ __('Encerrar sessões') }}" icon="log-out" :button="__('Encerrar')"
                            :description="__(':support login(s) do jogo e :support2 sessão(ões) no site abertos. O jogador precisa entrar de novo.', ['support' => $support['gameSessions'], 'support2' => $support['siteSessions']])" />
                        <x-admin.support-action :action="route('admin.players.support.password', $account['id'])" title="{{ __('Enviar link de troca de senha') }}" icon="key-round" :button="__('Enviar')"
                            :description="__('Manda para :account o link para criar uma senha nova e encerra as sessões. A equipe nunca vê a senha.', ['account' => $account['email'] ?: __('o e-mail da conta')])"
                            :confirm="__('Enviar o link de troca de senha e encerrar as sessões da conta?')" />
                        <x-admin.support-action :action="route('admin.players.support.two-factor', $account['id'])" title="{{ __('Desligar verificação em duas etapas') }}" icon="shield-off" :button="__('Desligar')" variant="danger"
                            description="{{ $support['twoFactor'] ? __('Ligada (').($support['twoFactor'] === 'email' ? __('código por e-mail') : __('aplicativo')).__('). Use só depois de confirmar que é o dono (ex.: Recovery Key, dados da conta).') : __('Está desligada nesta conta.') }}"
                            :confirm="__('Desligar a verificação em duas etapas? Só faça isso depois de confirmar que é o dono da conta.')" />
                        <x-admin.support-action :action="route('admin.players.support.email', $account['id'])" :title="__('Trocar e-mail')" icon="mail" :button="__('Trocar')" variant="danger"
                            :description="__('Atual: :account. O endereço antigo e o novo recebem um aviso.', ['account' => $account['email'] ?: '—'])"
                            :confirm="__('Trocar o e-mail da conta? Quem tem o e-mail controla a recuperação da conta.')">
                            <x-input name="email" type="email" maxlength="255" required placeholder="novo@email.com" aria-label="{{ __('Novo e-mail') }}" :value="old('email')" />
                            <x-form.error name="email" />
                        </x-admin.support-action>
                        @if ($support['accountDeletion'])
                            <x-admin.support-action :action="route('admin.players.support.account-deletion', $account['id'])" title="{{ __('Cancelar exclusão da conta') }}" icon="undo-2" :button="__('Cancelar exclusão')"
                                :description="__('A conta será excluída em :support.', ['support' => $support['accountDeletion']->format('d/m/Y H:i')])" />
                        @endif
                    </div>
                    <x-form.error name="support_reason" class="mt-2" />
                </x-admin.card>

                <x-admin.card title="{{ __('Personagens') }}" icon="users">
                    @if ($support['characters']->isEmpty())
                        <x-admin.empty icon="users">{{ __('A conta não tem personagens.') }}</x-admin.empty>
                    @else
                        <div class="space-y-4">
                            @foreach ($support['characters'] as $c)
                                <div>
                                    <p class="mb-1.5 flex flex-wrap items-center gap-1.5">
                                        <strong>{{ $c->name }}</strong><span class="text-[11px] text-muted">{{ __('nível') }} {{ $c->level }}</span>
                                        @if ($c->online)<x-badge variant="success" soft>{{ __('Online: só dá para mexer depois que sair') }}</x-badge>@endif
                                        @if ($c->delete_at)<x-badge variant="danger" soft>{{ __('Exclusão em') }} <x-date :value="$c->delete_at" format="date" /></x-badge>@endif
                                    </p>
                                    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                                        <x-admin.support-action :action="route('admin.players.support.rename', [$account['id'], $c->id])" title="{{ __('Trocar nome') }}" icon="pencil-line" :button="__('Trocar')"
                                            description="{{ __('Mesmas regras da criação de personagem. Tira o bloqueio de nome, se houver.') }}">
                                            <x-input name="name" maxlength="30" required placeholder="{{ __('Novo nome') }}" :aria-label="__('Novo nome de :name', ['name' => $c->name])" />
                                        </x-admin.support-action>
                                        @if ($support['towns'])
                                            <x-admin.support-action :action="route('admin.players.support.temple', [$account['id'], $c->id])" title="{{ __('Levar ao templo') }}" icon="landmark" :button="__('Levar')"
                                                description="{{ __('Para personagem preso: aparece no templo no próximo login.') }}">
                                                <x-select name="town_id" :options="$support['towns']" :selected="(string) $c->town_id" :aria-label="__('Cidade de :name', ['name' => $c->name])" />
                                            </x-admin.support-action>
                                        @endif
                                        @if ($c->delete_at)
                                            <x-admin.support-action :action="route('admin.players.support.deletion', [$account['id'], $c->id])" title="{{ __('Cancelar exclusão') }}" icon="undo-2" :button="__('Cancelar exclusão')"
                                                :description="__('O personagem seria excluído em :delete_at.', ['delete_at' => $c->delete_at->format('d/m/Y H:i')])" />
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <x-form.error name="name" class="mt-2" />
                    @endif
                </x-admin.card>
            @endunless
            @break

        @case('security')
            @if ($canModerate)
                <div class="grid grid-cols-1 gap-4 xl:grid-cols-[3fr_2fr]">
                    @if (! $ban && ! $account['staff'])
                        <x-admin.card title="{{ __('Banir conta') }}" icon="gavel" id="banir" class="self-start">
                            <form method="POST" action="{{ route('admin.players.ban', $account['id']) }}" class="space-y-3"
                                data-confirm="{{ __('Banir a conta :account? Ela não consegue mais entrar no jogo até o fim do prazo.', ['account' => $account['name']]) }}">
                                @csrf
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-[2fr_1fr]">
                                    <x-form-select name="reason" label="{{ __('Motivo') }}" :options="$punish['reasons']" :selected="old('reason', $punish['reason'])" placeholder="{{ __('Escolha o motivo') }}" mark="required" required
                                        hint="{{ __('O jogador vê este motivo ao tentar entrar.') }}" />
                                    <x-form-select name="days" label="{{ __('Duração') }}" :options="$punish['durations']" :selected="(string) old('days', $punish['suggestedDays'])" mark="required"
                                        :hint="$banHistory->isEmpty() ? __('Primeiro banimento da conta.') : __(':count banimento(s) anterior(es): a duração já vem aumentada.', ['count' => $banHistory->count()])" />
                                </div>
                                <x-field name="details" :label="__('Detalhe')" maxlength="200" :value="old('details', $punish['details'])" mark="optional"
                                    hint="{{ __('Vai junto do motivo, ex.: “cavebot em Roshamuul”. Obrigatório em “Outro motivo”.') }}" />
                                @if ($punish['ips'])
                                    <x-checkbox name="with_ip" :hint="__(':punish. Cuidado: bloqueia também quem divide a mesma internet (casa, lan house).', ['punish' => implode(', ', $punish['ips'])])">{{ __('Banir também os IPs dos personagens, pelo mesmo prazo') }}</x-checkbox>
                                @endif
                                <x-button variant="danger" icon="gavel">{{ __('Banir conta') }}</x-button>
                                <p class="text-[11px] text-muted">{{ __('As sessões do jogo são apagadas. Quem já está dentro do jogo continua até sair.') }}</p>
                            </form>
                        </x-admin.card>
                    @endif

                    <x-admin.card title="{{ __('Bloquear nome (namelock)') }}" icon="pencil-off" class="self-start">
                        @if ($punish['namelocks']->isNotEmpty())
                            <ul class="mb-3 space-y-2">
                                @foreach ($punish['namelocks'] as $playerId => $lockReason)
                                    <li class="rounded border border-line p-2 text-[12px]">
                                        <strong>{{ $punish['characters'][$playerId] ?? '#'.$playerId }}</strong> <span class="text-muted">— {{ $lockReason }}</span>
                                        <form method="POST" action="{{ route('admin.namelocks.remove', $playerId) }}" class="mt-1.5 flex flex-wrap items-center gap-1.5"
                                            data-confirm="{{ __('Retirar o bloqueio de nome? O personagem volta a entrar no jogo com o nome atual.') }}">
                                            @csrf
                                            <x-input name="unban_reason" maxlength="255" required placeholder="{{ __('Motivo') }}" aria-label="{{ __('Motivo para retirar o bloqueio') }}" class="w-48" />
                                            <x-button variant="secondary" size="sm" icon="lock-open">{{ __('Retirar') }}</x-button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($punish['characters'])
                            <form method="POST" action="{{ route('admin.players.namelock', $account['id']) }}" class="space-y-3"
                                data-confirm="{{ __('Bloquear o nome deste personagem? Ele não entra no jogo até trocar de nome.') }}">
                                @csrf
                                <x-form-select name="player_id" label="{{ __('Personagem') }}" :options="$punish['characters']" placeholder="{{ __('Escolha o personagem') }}" mark="required" required />
                                <x-field name="namelock_reason" label="{{ __('Motivo') }}" maxlength="255" mark="required" required />
                                <x-button variant="secondary" icon="pencil-off">{{ __('Bloquear nome') }}</x-button>
                                <p class="text-[11px] text-muted">{{ __('Prefere que o próprio jogador troque, com prazo? Use uma') }} <a href="{{ route('admin.players.show', ['account' => $account['id'], 'tab' => 'requirements', 'type' => 'rename_character']) }}" class="rt-link">{{ __('pendência de troca de nome') }}</a>.</p>
                            </form>
                        @else
                            <x-admin.empty icon="users">{{ __('A conta não tem personagens.') }}</x-admin.empty>
                        @endif
                    </x-admin.card>
                </div>
            @endif

            @if ($canModerate && ! $freeze)
                <x-admin.card title="{{ __('Congelar conta') }}" icon="snowflake" id="congelar">
                    <form method="POST" action="{{ route('admin.players.freeze', $account['id']) }}" class="space-y-3"
                        data-confirm="{{ __('Congelar a conta :account? O jogador recebe a mensagem num ticket e por e-mail.', ['account' => $account['name']]) }}">
                        @csrf
                        <fieldset>
                            <x-form.label mark="required">{{ __('Nível') }}</x-form.label>
                            <div class="grid gap-2 md:grid-cols-2">
                                @foreach ($freezeLevels as $key => [$title, $description])
                                    <x-form.choice name="level" :value="$key" :title="$title" :description="$description" :icon="$key === 'full' ? 'lock' : 'coins'" :checked="$key === 'full'" />
                                @endforeach
                            </div>
                            <x-form.error name="level" />
                        </fieldset>
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-[2fr_1fr]">
                            <x-field name="reason" label="{{ __('Motivo') }}" maxlength="255" mark="required" required hint="{{ __('Só a equipe vê. Fica no log de auditoria.') }}" />
                            <x-form-select name="review_days" :label="__('Revisar em')" :options="$reviewDays" selected="7" hint="{{ __('Depois disso o caso aparece como pendente no painel.') }}" />
                        </div>
                        <x-textarea name="player_message" label="{{ __('Mensagem para o jogador') }}" mark="required" maxlength="2000" rows="4" required
                            :value="__('Olá! Sua conta foi colocada em análise pela equipe e algumas ações ficam bloqueadas até a análise terminar. Se quiser enviar alguma informação que ajude, responda este ticket.')"
                            hint="{{ __('Abre um ticket na conta do jogador com esta mensagem; ele também recebe por e-mail.') }}" />
                        <x-button variant="danger" icon="snowflake">{{ __('Congelar conta') }}</x-button>
                        <p class="text-[11px] text-muted">{{ __('Quem já está dentro do jogo continua até sair: o bloqueio vale a partir do próximo login.') }}</p>
                    </form>
                </x-admin.card>
            @endif

            @if ($freezeHistory->isNotEmpty())
                <x-admin.card title="{{ __('Análises anteriores') }}" icon="snowflake" flush>
                    <x-table scroll>
                        <thead><tr><th>{{ __('Nível') }}</th><th>{{ __('Motivo') }}</th><th>{{ __('Congelada') }}</th><th>{{ __('Liberada') }}</th></tr></thead>
                        <tbody>
                            @foreach ($freezeHistory as $f)
                                <tr>
                                    <td>{{ $f->levelLabel() }}</td>
                                    <td class="whitespace-normal">{{ $f->reason }}</td>
                                    <td class="whitespace-nowrap"><x-date :value="$f->created_at" empty="—" /><span class="block text-[10px] text-muted">{{ $f->frozenBy?->name ?? '—' }}</span></td>
                                    <td class="whitespace-nowrap"><x-date :value="$f->lifted_at" empty="—" /><span class="block text-[10px] text-muted">{{ $f->liftedBy?->name ?? '—' }}@if ($f->lift_reason) · {{ $f->lift_reason }}@endif</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                </x-admin.card>
            @endif

            <x-admin.card title="{{ __('Histórico de banimentos') }}" icon="gavel" flush>
                @if ($banHistory->isEmpty())
                    <x-admin.empty icon="gavel">{{ __('Nenhum banimento anterior.') }}</x-admin.empty>
                @else
                    <x-table scroll>
                        <thead><tr><th>{{ __('Motivo') }}</th><th>{{ __('Banida em') }}</th><th>{{ __('Até') }}</th><th>{{ __('Por') }}</th></tr></thead>
                        <tbody>
                            @foreach ($banHistory as $b)
                                <tr>
                                    <td>{{ $b->reason }}</td>
                                    <td class="whitespace-nowrap"><x-date :value="$b->banned_at" empty="—" /></td>
                                    <td class="whitespace-nowrap"><x-date :value="$b->until" :empty="__('Permanente')" /></td>
                                    <td>{{ $b->by }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>

            <x-admin.card title="{{ __('Contas com o mesmo IP') }}" icon="network" flush>
                <x-slot:toolbar><span class="text-[11px] text-muted">{{ __('Outras contas cujo último login veio de um IP desta conta.') }}</span></x-slot:toolbar>
                @if ($sharedIp->isEmpty())
                    <x-admin.empty icon="network">{{ __('Nenhuma outra conta usou esses IPs.') }}</x-admin.empty>
                @else
                    <x-table scroll>
                        <thead><tr><th>{{ __('Conta') }}</th><th>{{ __('Personagem') }}</th><th>IP</th></tr></thead>
                        <tbody>
                            @foreach ($sharedIp as $row)
                                <tr>
                                    <td><a href="{{ route('admin.players.show', $row->account_id) }}" class="rt-link">{{ $row->account_name }}</a></td>
                                    <td>{{ $row->name }}</td>
                                    <td class="text-muted">{{ $row->ip }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>
            @break
    @endswitch
@endsection
