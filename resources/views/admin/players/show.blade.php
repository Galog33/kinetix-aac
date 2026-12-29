@extends('layouts.admin')

@section('title', $account['name'])

@section('header')
    <x-admin.page-header :title="$account['name']" :crumbs="['Jogadores' => null, 'Contas' => route('admin.players')]">
        <x-slot:badges>
            @if ($ban)<x-badge variant="danger" icon="gavel">Banida</x-badge>@endif
            @if ($freeze)<x-badge :variant="$freeze->blocksGame() ? 'danger' : 'warning'" icon="snowflake">Congelada · {{ $freeze->levelLabel() }}</x-badge>@endif
            @if ($account['vip_days'] > 0)<x-badge variant="gold" soft icon="crown">VIP {{ $account['vip_days'] }} days</x-badge>@endif
            @if ($account['staff'])<x-badge variant="info" soft>{{ $account['staff']->role->label() }}</x-badge>@endif
            @if ($characters->contains('online', true))<x-badge variant="success" soft icon="wifi">Online</x-badge>@endif
        </x-slot:badges>
        <x-slot:actions>
            @can('audit.view')
                <x-button variant="secondary" size="sm" :href="route('admin.audit', ['target' => 'account:'.$account['id']])" icon="history">Log History</x-button>
            @endcan
            @if ($canModerate && ! $freeze)
                <x-button variant="secondary" size="sm" :href="route('admin.players.show', ['account' => $account['id'], 'tab' => 'security']).'#congelar'" icon="snowflake">Freeze Account</x-button>
            @endif
            @if ($canModerate && ! $ban && ! $account['staff'])
                <x-button variant="danger" size="sm" :href="route('admin.players.show', ['account' => $account['id'], 'tab' => 'security']).'#banir'" icon="gavel">Ban account</x-button>
            @endif
            @if ($canAdjustCoins)
                <x-button size="sm" :href="route('admin.players.show', ['account' => $account['id'], 'tab' => 'coins'])" icon="coins">Ajustar coins</x-button>
            @endif
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="hash">Account {{ $account['id'] }}</x-admin.meta>
            <x-admin.meta icon="users"><strong>{{ $counts['characters'] }}</strong> characters</x-admin.meta>
            <x-admin.meta><x-coin :size="14" /><strong><x-number :value="$account['coins_transferable']" /></strong></x-admin.meta>
            <x-admin.meta><x-coin :size="14" :transferable="false" /><strong><x-number :value="$account['coins']" /></strong></x-admin.meta>
            <x-admin.meta icon="receipt">{{ $paid }} pagos</x-admin.meta>
            <x-admin.meta icon="calendar">Created in <x-date :value="$account['created']" format="date" empty="—" /></x-admin.meta>
        </x-slot:meta>
        <x-slot:tabs><x-admin.tabs :tabs="$tabs" :current="$tab" label="Account sections" /></x-slot:tabs>
    </x-admin.page-header>
@endsection

@section('content')
    @if ($ban)
        <x-alert type="error" icon="gavel" title="Banned account">
            {{ $ban->reason }} — since <x-date :value="$ban->banned_at" empty="—" />, @if ($ban->until)até <x-date :value="$ban->until" />@else{{ 'permanente' }}@endif. Banida por {{ $ban->by }}.
            @if ($canModerate)
                <form method="POST" action="{{ route('admin.players.unban', $account['id']) }}" class="mt-2 flex flex-wrap items-center gap-1.5"
                    data-confirm="The account's back in the game on time.">
                    @csrf
                    <x-input name="unban_reason" maxlength="255" required placeholder="Why Banning Has Been Removed" aria-label="Reason for withdrawing the ban" class="w-72" />
                    <x-button variant="secondary" size="sm" icon="lock-open">Remove Ban</x-button>
                </form>
                <x-form.error name="unban_reason" />
            @endif
        </x-alert>
    @endif

    @if ($freeze)
        <x-alert :type="$freeze->isDueForReview() ? 'error' : 'warning'" icon="snowflake" title="Conta congelada para análise ({{ $freeze->levelLabel() }})">
            <p>{{ $freeze->reason }}</p>
            <p class="mt-1 text-[11px]">
                {{ $freeze->levelDescription() }} Congelada em <x-date :value="$freeze->created_at" empty="—" /> por {{ $freeze->frozenBy?->name ?? '—' }}.
                Review until <strong><x-date :value="$freeze->review_at" format="date" /></strong>@if ($freeze->isDueForReview()) (vencido)@endif.
                @if ($freeze->ticket_id)
                    @can('tickets.reply')
                        Talk to the player in <a href="{{ route('admin.tickets.show', $freeze->ticket_id) }}" class="rt-link">ticket #{{ $freeze->ticket_id }}</a>.
                    @endcan
                @endif
            </p>
            @if ($canModerate)
                <form method="POST" action="{{ route('admin.freezes.lift', $freeze) }}" class="mt-2 flex flex-wrap items-center gap-1.5"
                    data-confirm="Release the account? The player is warned in the ticket and the ticket is closed.">
                    @csrf
                    <x-input name="lift_reason" maxlength="255" required placeholder="Conclusion of analysis (only the staff sees)" aria-label="Reason for release" class="w-72" />
                    <x-button variant="success" size="sm" icon="lock-open">Release account</x-button>
                </form>
                <x-form.error name="lift_reason" />
            @endif
        </x-alert>
    @endif

    @if ($loginAlerts->isNotEmpty())
        <x-alert :type="$loginAlerts->contains('severity', 'danger') ? 'error' : 'warning'" icon="shield-alert" title="Suspicious login to this account">
            <ul class="mt-1 space-y-0.5">
                @foreach ($loginAlerts as $alert)
                    <li>{{ $alert->title }} · <x-date :value="$alert->created_at" /></li>
                @endforeach
            </ul>
            <p class="mt-1 text-[11px]">
                Confira os IPs em <a href="{{ route('admin.players.show', ['account' => $account['id'], 'tab' => 'history', 'kind' => 'access']) }}" class="rt-link">History › Hits</a>.
                @can('payments.view')O alerta é encerrado no <a href="{{ route('admin.fraud') }}" class="rt-link">Antifraude</a>.@endcan
            </p>
        </x-alert>
    @endif

    @if ($pinnedNotes->isNotEmpty())
        <x-alert type="info" icon="pin" title="Fixed staff notes">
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
                <x-admin.card title="Staff notes" icon="notebook-pen" class="self-start">
                    <x-slot:toolbar><span class="text-[11px] text-muted">Only the staff sees. Fixed appear at the top of the chip and in the tickets of the account.</span></x-slot:toolbar>
                    <form method="POST" action="{{ route('admin.players.notes.store', $account['id']) }}" class="mb-3 space-y-2">
                        @csrf
                        <x-textarea name="body" rows="2" maxlength="2000" required placeholder="e.g. Player warned in ticket #120 about language. Next time ban." aria-label="New Note" />
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-checkbox name="pinned">Fixar no topo</x-checkbox>
                            <x-button size="sm" icon="notebook-pen">Save Note</x-button>
                        </div>
                    </form>
                    @if ($notes->isEmpty())
                        <x-admin.empty icon="notebook-pen">No note on this account.</x-admin.empty>
                    @else
                        <div class="space-y-2">
                            @foreach ($notes as $note)
                                <x-admin.note :note="$note">
                                    <form method="POST" action="{{ route('admin.notes.pin', $note) }}">
                                        @csrf
                                        <x-button variant="secondary" size="sm" :icon="$note->pinned ? 'pin-off' : 'pin'">{{ $note->pinned ? 'Desafixar' : 'Fixar' }}</x-button>
                                    </form>
                                    @if ($note->canBeDeletedBy(auth()->user()))
                                        <form method="POST" action="{{ route('admin.notes.destroy', $note) }}" data-confirm="Erase this note?">
                                            @csrf
                                            @method('DELETE')
                                            <x-button variant="secondary" size="sm" icon="trash-2" aria-label="Apagar nota" />
                                        </form>
                                    @endif
                                </x-admin.note>
                            @endforeach
                        </div>
                    @endif
                </x-admin.card>

                <x-admin.card title="Disciplinary History" icon="scale" flush class="self-start">
                    @if ($canModerate)
                        <x-slot:actions>
                            <x-button variant="secondary" size="sm" icon="triangle-alert"
                                :href="route('admin.players.show', ['account' => $account['id'], 'tab' => 'requirements', 'type' => 'acknowledge_warning'])">Advertir</x-button>
                        </x-slot:actions>
                    @endif
                    @if ($timeline->isEmpty())
                        <x-admin.empty icon="scale">No warning, no punishment.</x-admin.empty>
                    @else
                        <x-timeline label="Disciplinary History" class="p-3">
                            @foreach ($timeline as $item)
                                <x-timeline.item :title="$item->title" :icon="$item->icon" :variant="$item->variant" :date="$item->date" :by="$item->by">{{ $item->detail ? str($item->detail)->limit(300) : '' }}</x-timeline.item>
                            @endforeach
                        </x-timeline>
                    @endif
                </x-admin.card>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <x-admin.card title="Account" icon="user-round" flush>
                    <x-table variant="info">
                        <tbody>
                            <tr><th>Number</th><td>{{ $account['id'] }}</td></tr>
                            <tr><th>Name</th><td>{{ $account['name'] }}</td></tr>
                            <tr><th>E-mail</th><td class="break-all">{{ $account['email'] ?: '—' }}</td></tr>
                            <tr><th>Type in the game</th><td>{{ $account['type'] }}</td></tr>
                            <tr><th>Created in</th><td><x-date :value="$account['created']" empty="—" /></td></tr>
                            <tr><th>Last login on the site</th><td><x-date :value="$account['web_login']" empty="—" /></td></tr>
                            <tr><th>VIP Days</th><td>{{ $account['vip_days'] }}</td></tr>
                        </tbody>
                    </x-table>
                </x-admin.card>

                <x-admin.card title="Security" icon="shield-check" flush>
                    <x-table variant="info">
                        <tbody>
                            <tr>
                                <th>Two-step verification</th>
                                <td>
                                    @if ($account['two_factor'])
                                        <x-badge variant="success" soft>{{ $account['two_factor'] === 'app' ? 'App autenticador' : 'E-mail' }}</x-badge>
                                    @else
                                        <x-badge variant="warning" soft>Desligada</x-badge>
                                    @endif
                                </td>
                            </tr>
                            <tr><th>Situation</th><td>@if ($ban)<x-badge variant="danger" soft>Banida</x-badge>@elseif ($freeze)<x-badge variant="warning" soft>In analysis</x-badge>@else<x-badge variant="success" soft>No ban</x-badge>@endif</td></tr>
                            <tr><th>Previous bans</th><td>{{ $banHistory->count() }}</td></tr>
                            <tr><th>Accounts with the same IP</th><td>{{ $sharedIp->pluck('account_id')->unique()->count() }}</td></tr>
                            <tr><th>Site staff</th><td>{{ $account['staff'] ? $account['staff']->role->label() : 'No' }}</td></tr>
                        </tbody>
                    </x-table>
                </x-admin.card>
            </div>

            <x-admin.card title="Staff actions in this account" icon="scroll-text" flush>
                @if ($staffActions->isEmpty())
                    <x-admin.empty icon="scroll-text">The staff hasn't touched this account yet.</x-admin.empty>
                @else
                    <x-admin.audit-table :logs="$staffActions" />
                @endif
            </x-admin.card>
            @break

        @case('characters')
            <x-admin.card flush>
                @if ($characters->isEmpty())
                    <x-admin.empty icon="users">The account has no characters.</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th class="text-right">Level</th>
                                <th>Vocation</th>
                                <th>Grupo</th>
                                <th>Last login</th>
                                <th>Last IP</th>
                                <th class="text-right">Bank</th>
                                <th>Situation</th>
                                <th><span class="sr-only">Items</span></th>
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
                                            <a href="{{ route('admin.players', ['q' => $c->ip]) }}" class="rt-link" title="Accounts that entered through this IP">{{ $c->ip }}</a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-right"><x-number :value="$c->balance" /></td>
                                    <td class="whitespace-nowrap">
                                        @if ($c->deletion)<x-badge variant="danger" soft>Deleted</x-badge>
                                        @elseif ($c->online)<x-badge variant="success" soft>Online</x-badge>
                                        @else<span class="text-muted">Offline</span>@endif
                                    </td>
                                    <td class="text-right">
                                        <x-button :href="route('admin.players.items', [$account['id'], $c->id])" size="sm" variant="secondary" icon="backpack">Items</x-button>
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
                    <x-admin.empty icon="receipt">The bill never bought it at the store.</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>#</th><th>Date</th><th>Produto</th><th class="text-right">Amount</th><th>Situation</th></tr></thead>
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
                    <x-slot:footer><x-pagination :paginator="$payments" label="pedidos" /></x-slot:footer>
                @endif
            </x-admin.card>
            @break

        @case('coins')
            <div @class(['grid grid-cols-1 gap-4', 'xl:grid-cols-[2fr_1fr]' => $canAdjustCoins])>
                <x-admin.card title="Extrato" icon="list" flush>
                    <x-admin.coin-ledger :rows="$ledger" :show-account="false" />
                    @if ($ledger->hasPages())
                        <x-slot:footer><x-pagination :paginator="$ledger" label="movements" /></x-slot:footer>
                    @endif
                </x-admin.card>
                @if ($canAdjustCoins)
                    <x-admin.card title="Ajustar coins" icon="coins" class="self-start">
                        <x-admin.coin-adjust-form :account="$accountModel" />
                    </x-admin.card>
                @endif
            </div>
            @break

        @case('bazaar')
            <x-admin.card title="Characters sold" icon="store" flush>
                @if ($sold->isEmpty())
                    <x-admin.empty icon="store">The account never put a character on the market.</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>Auction</th><th>Character</th><th>Situation</th><th class="text-right">Lance</th><th>End</th></tr></thead>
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

            <x-admin.card title="Data throws" icon="gavel" flush>
                @if ($bids->isEmpty())
                    <x-admin.empty icon="gavel">The bill never bid.</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>Auction</th><th>Character</th><th>Situation</th><th class="text-right">Maximum pitch</th><th class="text-right">Reservado</th><th>Date</th></tr></thead>
                        <tbody>
                            @foreach ($bids as $bid)
                                <tr data-href="{{ route('admin.bazaar.show', $bid->auction_id) }}" class="cursor-pointer">
                                    <td class="text-muted">{{ $bid->auction_id }}</td>
                                    <td>
                                        <a href="{{ route('admin.bazaar.show', $bid->auction_id) }}" class="rt-link font-semibold">{{ $bid->name }}</a>
                                        @if ($bid->bidder_account_id == $account['id'])<x-badge variant="success" soft class="ml-1">Maior lance</x-badge>@endif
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
                    <x-admin.empty icon="life-buoy">The account never opened a ticket.</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>#</th><th>Date</th><th>Subject</th><th>Situation</th></tr></thead>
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
                <x-admin.card title="New to-do" icon="list-plus">
                    <form method="POST" action="{{ route('admin.players.requirements.store', $account['id']) }}" class="space-y-3"
                        data-confirm="Create to-do? The player is warned by email and on the account page.">
                        @csrf
                        @if ($prefill['ticket'])<input type="hidden" name="source_ticket_id" value="{{ $prefill['ticket'] }}">@endif
                        <fieldset>
                            <x-form.label mark="required">What the player needs to do</x-form.label>
                            <div class="grid gap-2 md:grid-cols-3">
                                @foreach ($requirementTypes as $key => [$title, $icon, $consequence])
                                    <x-form.choice name="type" :value="$key" :title="$title" :icon="$icon" :description="'If you win: '.$consequence" :checked="$prefill['type'] === $key" />
                                @endforeach
                            </div>
                            <x-form.error name="type" />
                        </fieldset>
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <x-form-select name="player_id" label="Character" :options="$requirementCharacters" :selected="$prefill['player']" placeholder="Choose the character"
                                hint="Just for the name change." />
                            <x-form-select name="due_days" label="Time limit" :options="$requirementDueDays" selected="3" mark="required" />
                        </div>
                        <x-textarea name="message" label="Message for the player" mark="required" maxlength="2000" rows="3" required
                            placeholder="E.g.: Your character's name has been reported for not following the name rules. Choose a new name."
                            hint="It appears on the to-dos page of the account and in the email." />
                        <x-button variant="danger" icon="list-plus">Create To-do</x-button>
                    </form>
                </x-admin.card>
            @endif

            <x-admin.card title="Account Pendencies" icon="list-checks" flush>
                @if ($requirements->isEmpty())
                    <x-admin.empty icon="list-checks">The staff never asked for anything from this account.</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>Pendence</th><th>Situation</th><th>Time limit</th><th>Created</th><th>Result</th><th></th></tr></thead>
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
                                            Cancelled by {{ $r->canceller?->name ?? '—' }} em <x-date :value="$r->resolved_at" empty="—" />
                                        @elseif ($r->resolution)
                                            {{ $r->resolution }}<span class="block text-[10px] text-muted"><x-date :value="$r->resolved_at" empty="—" /></span>
                                        @elseif ($r->expired_at)
                                            {{ $r->type === 'rename_character' ? 'Character locked by name (namelock).' : 'Time limit expired.' }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        @if ($canModerate && $r->isPending())
                                            <form method="POST" action="{{ route('admin.requirements.cancel', $r) }}" data-confirm="Cancelar esta pendência?{{ $r->expired_at && $r->type === 'rename_character' ? ' The namelock applied by her is removed.' : '' }}">
                                                @csrf
                                                <x-button variant="secondary" size="sm" icon="x">Cancel</x-button>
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
                <x-alert type="info">{{ $account['staff'] ? 'Staff accounts can\'t be altered around here.' : 'Your job doesn\'t do support shares in the accounts.' }}</x-alert>
            @else
                <x-admin.card title="Account" icon="user-cog">
                    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        <x-admin.support-action :action="route('admin.players.support.sessions', $account['id'])" title="Close Sessions" icon="log-out" button="Encerrar"
                            description="{{ $support['gameSessions'] }} login(s) do jogo e {{ $support['siteSessions'] }} sessão(ões) no site abertos. O jogador precisa entrar de novo." />
                        <x-admin.support-action :action="route('admin.players.support.password', $account['id'])" title="Send password exchange link" icon="key-round" button="Enviar"
                            description="Manda para {{ $account['email'] ?: 'the account email' }} o link para criar uma senha nova e encerra as sessões. A equipe nunca vê a senha."
                            confirm="Enviar o link de troca de senha e encerrar as sessões da conta?" />
                        <x-admin.support-action :action="route('admin.players.support.two-factor', $account['id'])" title="Shut down two-step verification" icon="shield-off" button="Desligar" variant="danger"
                            description="{{ $support['twoFactor'] ? 'Ligada ('.($support['twoFactor'] === 'email' ? 'e-mail code' : 'aplicativo').'). Use only after confirming that you are the owner (e.g. Recovery Key, account data).' : 'It\'s off in this account.' }}"
                            confirm="Desligar a verificação em duas etapas? Só faça isso depois de confirmar que é o dono da conta." />
                        <x-admin.support-action :action="route('admin.players.support.email', $account['id'])" title="Trocar e-mail" icon="mail" button="Trocar" variant="danger"
                            description="Atual: {{ $account['email'] ?: '—' }}. O endereço antigo e o novo recebem um aviso."
                            confirm="Trocar o e-mail da conta? Quem tem o e-mail controla a recuperação da conta.">
                            <x-input name="email" type="email" maxlength="255" required placeholder="novo@email.com" aria-label="New email" :value="old('email')" />
                            <x-form.error name="email" />
                        </x-admin.support-action>
                        @if ($support['accountDeletion'])
                            <x-admin.support-action :action="route('admin.players.support.account-deletion', $account['id'])" title="Cancel account deletion" icon="undo-2" button="Cancelar exclusão"
                                description="A conta será excluída em {{ $support['accountDeletion']->format('d/m/Y H:i') }}." />
                        @endif
                    </div>
                    <x-form.error name="support_reason" class="mt-2" />
                </x-admin.card>

                <x-admin.card title="Characters" icon="users">
                    @if ($support['characters']->isEmpty())
                        <x-admin.empty icon="users">The account has no characters.</x-admin.empty>
                    @else
                        <div class="space-y-4">
                            @foreach ($support['characters'] as $c)
                                <div>
                                    <p class="mb-1.5 flex flex-wrap items-center gap-1.5">
                                        <strong>{{ $c->name }}</strong><span class="text-[11px] text-muted">level {{ $c->level }}</span>
                                        @if ($c->online)<x-badge variant="success" soft>Online: you can only move after you leave</x-badge>@endif
                                        @if ($c->delete_at)<x-badge variant="danger" soft>Exclusion in <x-date :value="$c->delete_at" format="date" /></x-badge>@endif
                                    </p>
                                    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                                        <x-admin.support-action :action="route('admin.players.support.rename', [$account['id'], $c->id])" title="Change Name" icon="pencil-line" button="Trocar"
                                            description="Same rules as character creation, take the name lock off, if any.">
                                            <x-input name="name" maxlength="30" required placeholder="New Name" aria-label="Novo nome de {{ $c->name }}" />
                                        </x-admin.support-action>
                                        @if ($support['towns'])
                                            <x-admin.support-action :action="route('admin.players.support.temple', [$account['id'], $c->id])" title="Take to the temple" icon="landmark" button="Levar"
                                                description="For trapped character: appears in the temple in the next login.">
                                                <x-select name="town_id" :options="$support['towns']" :selected="(string) $c->town_id" aria-label="Cidade de {{ $c->name }}" />
                                            </x-admin.support-action>
                                        @endif
                                        @if ($c->delete_at)
                                            <x-admin.support-action :action="route('admin.players.support.deletion', [$account['id'], $c->id])" title="Cancel Delete" icon="undo-2" button="Cancelar exclusão"
                                                description="O personagem seria excluído em {{ $c->delete_at->format('d/m/Y H:i') }}." />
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
                        <x-admin.card title="Ban account" icon="gavel" id="banir" class="self-start">
                            <form method="POST" action="{{ route('admin.players.ban', $account['id']) }}" class="space-y-3"
                                data-confirm="Banir a conta {{ $account['name'] }}? Ela não consegue mais entrar no jogo até o fim do prazo.">
                                @csrf
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-[2fr_1fr]">
                                    <x-form-select name="reason" label="Reason" :options="$punish['reasons']" :selected="old('reason', $punish['reason'])" placeholder="Choose the reason" mark="required" required
                                        hint="The player sees this motive when trying to enter." />
                                    <x-form-select name="days" label="Duration" :options="$punish['durations']" :selected="(string) old('days', $punish['suggestedDays'])" mark="required"
                                        :hint="$banHistory->isEmpty() ? 'First ban on the account.' : $banHistory->count().' previous ban(s): the duration is already increased.'" />
                                </div>
                                <x-field name="details" label="Detalhe" maxlength="200" :value="old('details', $punish['details'])" mark="optional"
                                    hint="It goes along with the reason, e.g. “cavebot in Roshamuul”. Mandatory in “Another reason”." />
                                @if ($punish['ips'])
                                    <x-checkbox name="with_ip" hint="{{ implode(', ', $punish['ips']) }}. Cuidado: bloqueia também quem divide a mesma internet (casa, lan house).">Also ban characters' IPs for the same term</x-checkbox>
                                @endif
                                <x-button variant="danger" icon="gavel">Ban account</x-button>
                                <p class="text-[11px] text-muted">The sessions of the game are deleted. Whoever is already inside the game continues until it leaves.</p>
                            </form>
                        </x-admin.card>
                    @endif

                    <x-admin.card title="Block name (namelock)" icon="pencil-off" class="self-start">
                        @if ($punish['namelocks']->isNotEmpty())
                            <ul class="mb-3 space-y-2">
                                @foreach ($punish['namelocks'] as $playerId => $lockReason)
                                    <li class="rounded border border-line p-2 text-[12px]">
                                        <strong>{{ $punish['characters'][$playerId] ?? '#'.$playerId }}</strong> <span class="text-muted">— {{ $lockReason }}</span>
                                        <form method="POST" action="{{ route('admin.namelocks.remove', $playerId) }}" class="mt-1.5 flex flex-wrap items-center gap-1.5"
                                            data-confirm="Remove the name lock? The character is back in the game with the current name.">
                                            @csrf
                                            <x-input name="unban_reason" maxlength="255" required placeholder="Reason" aria-label="Reason to remove the lock" class="w-48" />
                                            <x-button variant="secondary" size="sm" icon="lock-open">Retirar</x-button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($punish['characters'])
                            <form method="POST" action="{{ route('admin.players.namelock', $account['id']) }}" class="space-y-3"
                                data-confirm="He's not in the game until he changes his name.">
                                @csrf
                                <x-form-select name="player_id" label="Character" :options="$punish['characters']" placeholder="Choose the character" mark="required" required />
                                <x-field name="namelock_reason" label="Reason" maxlength="255" mark="required" required />
                                <x-button variant="secondary" icon="pencil-off">Block Name</x-button>
                                <p class="text-[11px] text-muted">Would you prefer the player himself to switch, with a deadline? <a href="{{ route('admin.players.show', ['account' => $account['id'], 'tab' => 'requirements', 'type' => 'rename_character']) }}" class="rt-link">pending change of name</a>.</p>
                            </form>
                        @else
                            <x-admin.empty icon="users">The account has no characters.</x-admin.empty>
                        @endif
                    </x-admin.card>
                </div>
            @endif

            @if ($canModerate && ! $freeze)
                <x-admin.card title="Freeze Account" icon="snowflake" id="congelar">
                    <form method="POST" action="{{ route('admin.players.freeze', $account['id']) }}" class="space-y-3"
                        data-confirm="Congelar a conta {{ $account['name'] }}? O jogador recebe a mensagem num ticket e por e-mail.">
                        @csrf
                        <fieldset>
                            <x-form.label mark="required">Level</x-form.label>
                            <div class="grid gap-2 md:grid-cols-2">
                                @foreach ($freezeLevels as $key => [$title, $description])
                                    <x-form.choice name="level" :value="$key" :title="$title" :description="$description" :icon="$key === 'full' ? 'lock' : 'coins'" :checked="$key === 'full'" />
                                @endforeach
                            </div>
                            <x-form.error name="level" />
                        </fieldset>
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-[2fr_1fr]">
                            <x-field name="reason" label="Reason" maxlength="255" mark="required" required hint="It's on the audit log." />
                            <x-form-select name="review_days" label="Revisar em" :options="$reviewDays" selected="7" hint="Then the case appears as pending on the panel." />
                        </div>
                        <x-textarea name="player_message" label="Message for the player" mark="required" maxlength="2000" rows="4" required
                            :value="'Hello! Your account has been put into review by the staff and some actions are blocked until the analysis is finished. If you want to send any information that helps, please reply to this ticket.'"
                            hint="Opens a ticket in the player's account with this message; it also receives by email." />
                        <x-button variant="danger" icon="snowflake">Freeze Account</x-button>
                        <p class="text-[11px] text-muted">Whoever is already inside the game continues until it leaves: the lock is worth from the next login.</p>
                    </form>
                </x-admin.card>
            @endif

            @if ($freezeHistory->isNotEmpty())
                <x-admin.card title="Previous analyses" icon="snowflake" flush>
                    <x-table scroll>
                        <thead><tr><th>Level</th><th>Reason</th><th>Congelada</th><th>Liberada</th></tr></thead>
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

            <x-admin.card title="Ban history" icon="gavel" flush>
                @if ($banHistory->isEmpty())
                    <x-admin.empty icon="gavel">No previous bans.</x-admin.empty>
                @else
                    <x-table scroll>
                        <thead><tr><th>Reason</th><th>Banida em</th><th>Until</th><th>Por</th></tr></thead>
                        <tbody>
                            @foreach ($banHistory as $b)
                                <tr>
                                    <td>{{ $b->reason }}</td>
                                    <td class="whitespace-nowrap"><x-date :value="$b->banned_at" empty="—" /></td>
                                    <td class="whitespace-nowrap"><x-date :value="$b->until" empty="Permanente" /></td>
                                    <td>{{ $b->by }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>

            <x-admin.card title="Accounts with the same IP" icon="network" flush>
                <x-slot:toolbar><span class="text-[11px] text-muted">Other accounts whose last login came from an IP of this account.</span></x-slot:toolbar>
                @if ($sharedIp->isEmpty())
                    <x-admin.empty icon="network">No other account used these IPs.</x-admin.empty>
                @else
                    <x-table scroll>
                        <thead><tr><th>Account</th><th>Character</th><th>IP</th></tr></thead>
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
