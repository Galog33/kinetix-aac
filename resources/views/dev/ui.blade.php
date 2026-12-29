@extends('layouts.app')

@section('title', 'Component Catalogue')

{{-- Catálogo vivo dos componentes (só existe com APP_ENV=local). Ao criar um componente novo, adicione um exemplo aqui. --}}
@section('content')
    <x-panel title="Buttons (x-button)" icon="sparkles">
        <div class="space-y-3">
            @foreach (['md', 'sm', 'lg'] as $size)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="w-8 text-[10px] text-muted">{{ $size }}</span>
                    <x-button :size="$size" type="button">Primary</x-button>
                    <x-button :size="$size" variant="secondary" type="button">Secondary</x-button>
                    <x-button :size="$size" variant="success" type="button" icon="download">Success</x-button>
                    <x-button :size="$size" variant="danger" type="button" icon="file-warning">Danger</x-button>
                    <x-button :size="$size" type="button" disabled>Disabled</x-button>
                    <x-button :size="$size" href="#" disabled>Link disabled</x-button>
                </div>
            @endforeach
            <div class="flex flex-wrap items-center gap-2">
                <x-back-link href="#">Back to Account</x-back-link>
                <x-button href="#" icon-right="chevron-right">Next post</x-button>
            </div>
            <x-button block type="button">Block</x-button>
        </div>
    </x-panel>

    <x-panel title="Alertas (x-alert)" icon="info">
        <div class="space-y-2">
            <x-alert>Changes saved successfully.</x-alert>
            <x-alert type="error">The chosen name is already in use.</x-alert>
            <x-alert type="error" icon="file-warning">The store isn't active yet.</x-alert>
            <x-alert type="warning" icon="file-warning" title="Attention: this action is permanent" class="text-xs"><p>After the deadline, the account cannot be recovered.</p></x-alert>
            <x-alert type="info" icon="info">You can edit your information every 30 days.</x-alert>
        </div>
    </x-panel>

    <x-panel title="Modais (x-modal, data-confirm)" icon="app-window">
        <p class="mb-3 text-xs">Action Confirmation: Only <code>data-confirm</code> in the form, button or link. The modal copies the text and color of the button.</p>
        <div class="flex flex-wrap gap-2">
            <form method="GET" action="{{ route('dev.ui') }}" data-confirm="Save character changes?">
                <x-button icon="check">Save</x-button>
            </form>
            <form method="GET" action="{{ route('dev.ui') }}" data-confirm="You can't undo it.">
                <x-button variant="danger" icon="trash-2">Delete</x-button>
            </form>
            <x-button variant="secondary" :href="route('dev.ui')" data-confirm="Get off this page?" data-confirm-title="Leave unsaved" data-confirm-button="Log Out">Link Confirmed</x-button>
            <x-button variant="secondary" type="button" data-modal-open="#ui-modal-regras" icon="scroll-text">Modal with content</x-button>
            <x-button variant="secondary" type="button" data-modal-open="#ui-modal-aviso" icon="triangle-alert">Warning Modal</x-button>
        </div>

        <x-modal id="ui-modal-regras" title="Server Rules" icon="scroll-text">
            <p class="mb-2">Free content: text, <x-badge variant="gold">selos</x-badge>, tables and forms.</p>
            <x-field name="ui_modal_nome" label="Character name" icon="user" />
            <x-slot:footer>
                <x-button type="button" variant="secondary" data-modal-close>Close</x-button>
                <x-button type="button" data-modal-close icon="check">Entendi</x-button>
            </x-slot:footer>
        </x-modal>

        <x-modal id="ui-modal-aviso" size="sm" tone="warning" title="Warning" :dismissible="false">
            This modal only closes by the button (without Esc, X or click outside).
            <x-slot:footer><x-button type="button" data-modal-close>Entendi</x-button></x-slot:footer>
        </x-modal>
    </x-panel>

    <x-panel title="Toast, tooltip and sending button" icon="bell-ring">
        <p class="mb-2 text-xs">Toast: <code>->with('toast', '...')</code> no controller, <code>toast('...')</code> no JS ou <code>data-toast</code> on a button.</p>
        <div class="mb-4 flex flex-wrap gap-2">
            <x-button type="button" data-toast="Lance registrado com sucesso." icon="circle-check">Success</x-button>
            <x-button type="button" variant="danger" data-toast="Saldo insuficiente para este lance." data-toast-type="error" icon="circle-x">Error</x-button>
            <x-button type="button" variant="secondary" data-toast="O leilão termina em 5 minutos." data-toast-type="warning" icon="triangle-alert">Warning</x-button>
            <x-button type="button" variant="secondary" data-toast="Servidor reinicia às 06:00." data-toast-type="info" icon="info">Info</x-button>
        </div>

        <p class="mb-2 text-xs">Tooltip: <code>data-tooltip="..."</code> (o <code>title="..."</code> old also turns site tooltip).</p>
        <div class="mb-4 flex flex-wrap items-center gap-3 text-xs">
            <x-button size="sm" variant="secondary" type="button" icon="settings" data-tooltip="Configurações da conta" aria-label="Settings" />
            <span class="underline decoration-dotted" data-tooltip="Experiência multiplicada até o nível 50.">Rate 15x</span>
            <span class="underline decoration-dotted" title="Vem de um title= comum.">Com title</span>
        </div>

        <p class="mb-2 text-xs">Sending button: every POST form shows the spinner on the button and does not send twice (Get only with <code>data-loading</code>; <code>data-no-loading</code> desliga).</p>
        <form method="GET" action="{{ route('dev.ui') }}" data-loading>
            <x-button icon="gavel">Dar lance</x-button>
        </form>
    </x-panel>

    <x-panel title="Empty, date and character (x-empty, x-date, x-character.link)" icon="calendar">
        <div class="grid gap-3 sm:grid-cols-3">
            <x-card compact><x-empty compact>No blessings.</x-empty></x-card>
            <x-card compact><x-empty icon="circle-check" tone="success">Your account has no punishment.</x-empty></x-card>
            <x-card compact>
                <x-empty icon="ticket">
                    No tickets found.
                    <x-slot:action><x-button size="sm" icon="plus" :href="route('dev.ui')">Create ticket</x-button></x-slot:action>
                </x-empty>
            </x-card>
        </div>
        <x-table variant="info" class="mt-3">
            <tr><th>datetime (default)</th><td><x-date :value="now()->subHours(3)" /></td></tr>
            <tr><th>date / day / time</th><td><x-date :value="now()" format="date" /> · <x-date :value="now()" format="day" /> · <x-date :value="now()" format="time" /></td></tr>
            <tr><th>long / long-time</th><td><x-date :value="now()" format="long" /> · <x-date :value="now()" format="long-time" /></td></tr>
            <tr><th>relative</th><td><x-date :value="now()->subDays(2)" format="relative" /></td></tr>
            <tr><th>game timestamp</th><td><x-date :value="now()->addDay()->timestamp" format="relative" /></td></tr>
            <tr><th>sem data</th><td><x-date :value="null" empty="—" /></td></tr>
            <tr><th>character</th><td><x-character.link name="Bubble" /> · <x-character.link name="Bubble" class="font-semibold" external /></td></tr>
        </x-table>
    </x-panel>

    <x-panel title="Progress, tabs, see more, count and menu" icon="list-plus">
        <div class="grid gap-3 sm:grid-cols-2">
            <x-card compact class="space-y-2">
                <x-progress :value="37" label="37% of the period" />
                <x-progress :value="8" :max="10" variant="gold" />
                <x-progress :value="64" size="md" variant="success" />
                <x-progress :value="90" size="md" variant="danger" />
            </x-card>
            <x-card compact class="space-y-2 text-xs">
                <p>Termina em <strong><x-countdown :until="now()->addMinutes(3)->addSeconds(20)" /></strong> · <x-countdown :until="now()->addHours(5)" /> · <x-countdown :until="now()->addDays(2)" /> · <x-countdown :until="now()->subMinute()" ended="Expirado" /></p>
                <div class="flex items-center justify-between">
                    <span>Action menu (</span>
                    <x-dropdown label="Example actions">
                        <x-dropdown.item href="#" icon="square-pen">Edit</x-dropdown.item>
                        <x-dropdown.item data-toast="Copiado!" icon="copy">Copy</x-dropdown.item>
                        <x-dropdown.item href="#" data-confirm="Delete the example?" data-confirm-type="Exemplo" icon="trash-2" danger>Delete (enter name)</x-dropdown.item>
                    </x-dropdown>
                </div>
            </x-card>
        </div>
        <x-tabs label="Exemplo de abas" current="news" class="mt-3" :items="['all' => ['label' => 'All', 'href' => '#', 'icon' => 'layers'], 'news' => ['label' => 'News', 'href' => '#', 'icon' => 'newspaper', 'count' => 12], 'events' => ['label' => 'Events', 'href' => '#', 'hint' => 'Server Events']]" />
        <x-tabs label="Filtrar por letra" current="B" tight class="mt-2" :items="collect(range('A', 'H'))->mapWithKeys(fn ($l) => [$l => ['label' => $l, 'href' => '#']])->all()" />
        <div class="mt-3 rounded border border-line">
            <x-disclosure title="Uso de programas proibidos" summary="Bots, macros e afins.">Details that come up when you open.</x-disclosure>
            <x-disclosure title="It's already open." open>Visible content.</x-disclosure>
        </div>
        <x-alert error="exemplo" class="mt-3" />
        <p class="mt-2 text-[11px] text-muted"><code>&lt;x-alert error="campo" /&gt;</code> only appears when the field has validation error.</p>
    </x-panel>

    <x-panel title="Numbers, gold, online, abstract and copy" icon="hash">
        <x-table variant="info">
            <tbody>
                <tr><th>x-number</th><td><x-number :value="1234567" /> · <x-number :value="12.345" :decimals="1" /> · <x-number :value="1234567" compact /> · <x-number :value="2500000000" compact /></td></tr>
                <tr><th>x-gold</th><td><x-gold :value="150000" /> · <x-gold :value="12500000" compact /> · <x-gold :value="null" /></td></tr>
                <tr><th>x-online-dot</th><td class="space-x-3"><x-character.link name="Bubble" /> <x-online-dot online /> <x-online-dot online label /> <x-online-dot :online="false" label /> <x-online-dot :online="false" label offline-tone="danger" /> <x-online-dot :online="false" show-offline /> <x-online-dot online pulse /></td></tr>
                <tr><th>x-character.summary</th><td><x-character.summary vocation="Elder Druid" :level="241" world="OTServBR-Global" /><br><x-character.summary :vocation="1" :level="8" class="text-[10px] text-muted" /></td></tr>
                <tr><th>x-copy</th><td><x-copy value="BEMVINDO2026" class="font-mono" /> · <x-copy value='alana sio "name"' label="Copy command" class="font-mono" /> · <x-button size="sm" variant="secondary" icon="copy" data-copy-text="texto do botão">Copy button</x-button></td></tr>
            </tbody>
        </x-table>
    </x-panel>

    <x-panel title="Search, sorting, filters and loading" icon="list-filter">
        <x-search-bar :action="route('dev.ui')" value="exemplo" placeholder="Name or account" :keep="['tab' => 'x']">
            <x-select name="cat" :options="['a' => 'Category A', 'b' => 'Category B']" placeholder="All categories" aria-label="Category" class="w-40" />
        </x-search-bar>
        <x-table class="mt-3">
            <thead><tr>
                <x-table.sort column="name" sort="level" direction="desc">Name</x-table.sort>
                <x-table.sort column="level" sort="level" direction="desc" first="desc" align="center">Level</x-table.sort>
                <th>Vocation</th>
            </tr></thead>
            <tbody><tr><td>Bubble</td><td class="text-center">241</td><td>Elder Druid</td></tr></tbody>
        </x-table>
        <x-filter-chips class="mt-3" :filters="[['label' => 'Vocation: Druid', 'params' => ['vocation']], ['label' => 'Level: 100 to 200', 'params' => ['level_min', 'level_max']]]" />
        <div class="mt-3 grid gap-3 sm:grid-cols-[2.5rem_1fr_8rem] items-center">
            <x-skeleton variant="avatar" class="size-10" />
            <x-skeleton :lines="3" />
            <x-skeleton variant="box" class="h-16" />
        </div>
        <div id="dev-loading-demo" class="rt-loading mt-3 rounded border border-line p-2 text-xs" aria-busy="true">Current list fainted while the filter loads (<code>data-loading-target</code>).</div>
    </x-panel>

    <x-panel title="Steps, password, file, timeline and avatar" icon="list-ordered">
        <x-steps :steps="['Choose', 'Revisar', 'Payment']" :current="2" label="Buying Steps" />
        <x-steps class="mt-4" label="Andamento do pedido" :steps="[
            ['label' => 'Created request', 'icon' => 'shopping-cart', 'state' => 'done', 'hint' => '10/12/2026 14:00'],
            ['label' => 'Payment failed', 'icon' => 'x', 'state' => 'failed', 'hint' => 'Pending'],
            ['label' => '250 coins creditadas', 'icon' => 'coins', 'hint' => 'Pending'],
        ]" />
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <x-field name="dev_password" label="New password" type="password" icon="lock" autocomplete="new-password" strength />
            <x-field name="dev_password_current" label="Current password" type="password" icon="lock" autocomplete="off" />
            <x-file-input name="dev_logo" label="Logo" accept="image/png,image/jpeg" :max-kb="100" preview hint="PNG or JPG up to 100 KB." />
            <x-file-input name="dev_files[]" label="Annexes" accept="image/*" :max="3" :max-kb="2048" button="Anexar imagem" icon="image-plus" preview mark="optional" />
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-timeline label="History example">
                <x-timeline.item title="Banned for 7 days" icon="gavel" variant="danger" :date="now()->subDay()" by="Admin">Use of unauthorized program.</x-timeline.item>
                <x-timeline.item title="Warning" icon="triangle-alert" variant="warning" :date="now()->subDays(9)" by="Tutor" />
                <x-timeline.item title="Account created" icon="user-plus" variant="success" :date="now()->subYear()" />
            </x-timeline>
            <div class="flex flex-wrap items-center gap-2">
                <x-avatar name="Bubble" size="sm" />
                <x-avatar name="Eternal Oblivion" />
                <x-avatar name="Kharos" size="lg" />
                <x-avatar name="Admin" tone="gold" size="lg" />
                <x-avatar name="Logo" src="/images/brand/icon.png" size="lg" />
            </div>
        </div>
    </x-panel>

    <x-panel title="Cards (x-card, x-stat)" icon="book-open">
        <div class="grid gap-2 sm:grid-cols-3">
            <x-card title="Card Title">Content of an ordinary card.</x-card>
            <x-card as="a" href="#" compact>Clickable Card (compact)</x-card>
            <x-stat label="Members" class="text-center">42</x-stat>
        </div>
    </x-panel>

    <x-panel title="Selos (x-badge)" icon="award">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['neutral', 'success', 'danger', 'warning', 'info', 'gold', 'purple'] as $variant)
                    <x-badge :variant="$variant">{{ $variant }}</x-badge>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['neutral', 'success', 'danger', 'warning', 'info', 'gold', 'purple'] as $variant)
                    <x-badge :variant="$variant" soft>{{ $variant }} soft</x-badge>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <x-badge variant="gold" soft pill icon="award">Veterano</x-badge>
                <x-badge variant="success" class="uppercase">Open</x-badge>
                <x-world.pvp-badge type="Optional PvP" />
                <x-world.pvp-badge type="Open PvP" />
                <x-world.pvp-badge type="Retro Open PvP" />
                <x-world.pvp-badge type="Hardcore PvP" />
            </div>
        </div>
    </x-panel>

    <x-panel title="Coins (x-coin)" icon="coins">
        <div class="flex flex-wrap items-center gap-4 text-xs">
            <span class="inline-flex items-center gap-1"><x-coin />1.500 Coins</span>
            <span class="inline-flex items-center gap-1"><x-coin :transferable="false" />250 Coins (non-transferable)</span>
            <span class="inline-flex items-center gap-1"><x-coin cosmetic />3 Cosmetic Tokens</span>
            <x-coin :size="24" />
            <x-coin :transferable="false" :size="24" />
            <x-coin :size="36" />
        </div>
    </x-panel>

    <x-panel title="Tabelas (x-table)" icon="file-text">
        <div class="grid gap-3 md:grid-cols-2">
            <x-table scroll>
                <thead><tr><th>Name</th><th>Vocation</th><th class="text-right">Level</th></tr></thead>
                <tbody>
                    <tr><td><a href="#" class="rt-link">Knight Hero</a></td><td>Elite Knight</td><td class="text-right">312</td></tr>
                    <tr><td><a href="#" class="rt-link">Mage Lord</a></td><td>Master Sorcerer</td><td class="text-right">287</td></tr>
                    <tr><td><a href="#" class="rt-link">Druid Bloom</a></td><td>Elder Druid</td><td class="text-right">250</td></tr>
                </tbody>
            </x-table>
            <x-table variant="info">
                <tbody>
                    <tr><th><x-icon name="user" class="w-3 h-3" />Name</th><td>Knight Hero</td></tr>
                    <tr><th><x-icon name="award" class="w-3 h-3" />Vocation</th><td>Elite Knight</td></tr>
                    <tr><th><x-icon name="zap" class="w-3 h-3" />Level</th><td>312</td></tr>
                </tbody>
            </x-table>
        </div>
    </x-panel>

    <x-panel title="Icons (x-icon)" icon="sparkles">
        <p class="mb-2 text-[11px] text-muted">Any name of <a href="https://lucide.dev/icons" class="rt-link" target="_blank" rel="noopener">lucide.dev/icons</a> funciona. Logos de marcas ficam em resources/svg/brands.</p>
        <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
            @foreach (['crown', 'coins', 'swords', 'skull', 'shield-check', 'key-round', 'user-plus', 'trophy', 'calendar', 'ticket', 'circle-check', 'circle-x', 'discord', 'google', 'twitch', 'instagram'] as $ico)
                <x-card compact class="flex flex-col items-center gap-1 text-[10px]"><x-icon :name="$ico" class="w-5 h-5" />{{ $ico }}</x-card>
            @endforeach
        </div>
    </x-panel>

    <x-panel title="Forms" icon="pen-line">
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="demo_name" label="Character Name" icon="user" mark="required" placeholder="Ex: Knight Hero" hint="Between 3 and 29 letters." />
            <x-form-select name="demo_sex" label="Sex" icon="users" :options="['male' => 'Male', 'female' => 'Female']" />
            <x-textarea name="demo_comment" label="Comment" mark="optional" rows="3" placeholder="It's on the public page." />
            <div class="space-y-3">
                <x-field name="demo_world" label="World (deactivated)" value="OTServBR-Global" disabled />
                <x-checkbox name="demo_terms" hint="Second line smaller, optional.">I read and accept the <a href="#" class="rt-link">rules</a></x-checkbox>
                <div class="flex flex-wrap gap-4">
                    <x-checkbox name="demo_check_on" checked>Marcada</x-checkbox>
                    <x-checkbox name="demo_check_off" disabled>Deactivated</x-checkbox>
                    <x-checkbox name="demo_check_lock" checked disabled>Marked and disabled</x-checkbox>
                </div>
            </div>
            <fieldset class="space-y-1.5">
                <x-form.label>Radios (x-radio)</x-form.label>
                <x-radio name="demo_plan" value="month" checked hint="Renews every month.">VIP mensal</x-radio>
                <x-radio name="demo_plan" value="year">VIP anual</x-radio>
                <x-radio name="demo_plan" value="life" disabled>Vitality (unavailable)</x-radio>
                <x-form.error name="demo_plan" />
            </fieldset>
            <div>
                <x-form.label>Code 2FA (x-code-input)</x-form.label>
                <x-code-input name="demo_code" />
            </div>
            <x-form.option-list name="demo_options" label="Options (x-form.option-list)" :values="['Yes', 'No']" :max="5" mark="required" hint="Enter creates the next one; paste multiple lines creates an option per line." class="mb-4" />
            <fieldset class="sm:col-span-2">
                <x-form.label>Type (x-form.choice)</x-form.label>
                <div class="grid gap-2 sm:grid-cols-3">
                    <x-form.choice name="demo_type" value="a" icon="newspaper" title="News" description="Homepage on the site." checked />
                    <x-form.choice name="demo_type" value="b" icon="zap" title="Quick update" description="A line in the home page list." />
                    <x-form.choice name="demo_type" value="c" icon="lightbulb" title="Client Tip" description="Aparece dentro do client." />
                </div>
            </fieldset>
        </div>
    </x-panel>

    <x-panel title="Filters" icon="search">
        <div class="grid gap-2 text-xs sm:grid-cols-3">
            <x-input name="demo_search" placeholder="guild name" />
            <x-input name="demo_level" type="number" min="0" placeholder="Minimum level" />
            <x-select name="demo_status" :options="['open' => 'Open', 'closed' => 'Deal']" placeholder="All Status" />
        </div>
    </x-panel>
    <x-panel title="Staff panel (x-admin.*, x-stat large)" icon="shield-check">
        <div class="mb-3 grid grid-cols-2 gap-3 sm:grid-cols-[16rem_1fr]">
            <div class="h-80"><x-admin.sidebar :groups="['Geral' => [['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => '#', 'active' => true]], 'Jogadores' => [['label' => 'Bans', 'icon' => 'gavel', 'href' => null, 'active' => false]], 'Sistema' => [['label' => 'Log de Auditoria', 'icon' => 'scroll-text', 'href' => '#', 'active' => false]]]" /></div>
            <div class="space-y-3">
                <x-stat label="Online players" icon="users" large>1.178</x-stat>
                <x-stat label="Members">12</x-stat>
            </div>
        </div>
        <x-admin.audit-table :logs="collect([(new \App\Models\StaffAuditLog)->forceFill(['action' => 'staff.grant', 'world' => 'auroria', 'target_label' => 'Fulano', 'reason' => 'New GM', 'ip' => '127.0.0.1', 'created_at' => now()])])" />
    </x-panel>
    <x-panel title="Survey result (x-poll.results)" icon="chart-bar">
        <x-poll.results :options="collect([(new \App\Models\PollOption)->forceFill(['id' => 1, 'text' => 'Yes, I want the merge.']), (new \App\Models\PollOption)->forceFill(['id' => 2, 'text' => 'No, keep the worlds']), (new \App\Models\PollOption)->forceFill(['id' => 3, 'text' => 'Tanto faz'])])" :counts="[1 => 42, 2 => 17, 3 => 5]" :my-vote="2" />
    </x-panel>

    <x-panel title="Conversa de ticket (x-ticket.thread)" icon="life-buoy">
        <x-ticket.thread staff-names :ticket="(new \App\Models\Ticket)->forceFill(['id' => 1])->setRelation('messages', collect([
            (new \App\Models\TicketMessage)->forceFill(['from_staff' => false, 'author' => 'Player', 'body' => 'My character got stuck on the depot wall.', 'created_at' => now()->subHour()])->setRelation('attachments', collect()),
            (new \App\Models\TicketMessage)->forceFill(['from_staff' => true, 'author' => 'god', 'body' => 'He\'s already been moved to the temple.', 'created_at' => now()])->setRelation('attachments', collect()),
        ]))" />
    </x-panel>

    <x-panel title="Ready message (x-ticket.reply-button)" icon="message-square-text">
        <input type="hidden" id="ticket-reply-id">
        <x-ticket.reply-button :reply="(new \App\Models\TicketReply)->forceFill(['id' => 1, 'title' => 'Greeting'])" text="Hello, so-and-so!" target="#ui-ticket-reply" />
        <x-textarea name="ui_ticket_reply" id="ui-ticket-reply" label="Message" rows="2" />
    </x-panel>

    <x-panel title="Ticket attachments (x-ticket.attach)" icon="image-plus">
        <x-ticket.attach />
    </x-panel>

    <x-panel title="Problemas conhecidos (x-support.known-issues)" icon="triangle-alert">
        <x-support.known-issues :issues="collect([
            (new \App\Models\KnownIssue)->forceFill(['title' => 'Coins do PIX demorando', 'body' => 'PIX payments are taking up to an hour.', 'updated_at' => now()]),
            (new \App\Models\KnownIssue)->forceFill(['title' => 'Server crash at 2:00.', 'body' => 'Lost items have been returned.', 'resolved_at' => now(), 'updated_at' => now()]),
        ])" />
    </x-panel>

    <x-panel title="Deadline, note and ticket evaluation (x-ticket.deadline, x-ticket.stars, x-ticket.rating)" icon="star">
        <div class="flex flex-wrap items-center gap-4">
            <x-ticket.deadline :ticket="(new \App\Models\Ticket)->forceFill(['status' => 'open', 'priority' => 'high', 'last_reply_at' => now()->subHours(14)])" />
            <x-ticket.deadline :ticket="(new \App\Models\Ticket)->forceFill(['status' => 'open', 'priority' => 'low', 'last_reply_at' => now()])" />
            <x-ticket.stars :value="4" />
        </div>
        <x-ticket.rating class="mt-3" action="#" :ticket="(new \App\Models\Ticket)->forceFill(['status' => 'closed', 'rating' => 5])" />
    </x-panel>

    <x-panel title="Panel bar chart (x-admin.bars)" icon="chart-column">
        <x-admin.bars class="max-w-md" label="Online per hour" unit="online" from="10h" to="15h"
            :bars="[['label' => '10h', 'value' => 40], ['label' => '11h', 'value' => 85], ['label' => '12h', 'value' => null], ['label' => '13h', 'value' => 120], ['label' => '14h', 'value' => 96], ['label' => '15h', 'value' => 60]]" />
    </x-panel>

    <x-panel title="Account history (x-admin.account-timeline)" icon="history">
        <x-admin.account-timeline account-id="1" :history="['kind' => '', 'from' => null, 'to' => null, 'retentionDays' => 180,
            'chips' => [['key' => '', 'label' => 'Tudo', 'href' => '#', 'count' => 1], ['key' => 'access', 'label' => 'Acessos', 'href' => '#', 'count' => 1]],
            'items' => new \Illuminate\Pagination\LengthAwarePaginator([(object) ['title' => 'Entrou no site', 'icon' => 'log-in', 'variant' => 'neutral', 'date' => now(), 'by' => null,
                'detail' => null, 'ip' => '127.0.0.1', 'agent' => 'Chrome em Windows', 'url' => null, 'link' => null]], 1, 30)]" />
    </x-panel>

    <x-panel title="Internal note and account context (x-admin.note, x-admin.account-context)" icon="notebook-pen">
        @php
            $demoNote = (new \App\Models\AccountNote)->forceFill(['body' => 'Noted in ticket #120 on language. Next time banishment.', 'pinned' => true, 'created_at' => now()]);
        @endphp
        <div class="grid max-w-2xl gap-3 md:grid-cols-2">
            <x-admin.note :note="$demoNote"><x-button variant="secondary" size="sm" icon="pin-off">Desafixar</x-button></x-admin.note>
            <x-admin.account-context :context="['notes' => collect([$demoNote]), 'notesTotal' => 3, 'warnings' => 1, 'bans' => 2, 'freezes' => 0]" href="#" />
        </div>
    </x-panel>

    <x-panel title="Supporting chip action (x-admin.support-action)" icon="life-buoy">
        <div class="grid max-w-2xl gap-3 md:grid-cols-2">
            <x-admin.support-action action="#" title="Close Sessions" description="Drop the login on the site and in the game." button="Encerrar" icon="log-out" />
            <x-admin.support-action action="#" title="Trocar e-mail" button="Trocar" icon="mail" confirm="Trocar o e-mail?">
                <x-field name="email" type="email" placeholder="novo@email.com" />
            </x-admin.support-action>
        </div>
    </x-panel>

    <x-panel title="Quick panel search (x-admin.command)" icon="search">
        <p class="mb-2 text-xs text-muted">No painel ela abre com Ctrl+K. Aqui, as páginas filtram ao digitar; a busca no servidor só responde para quem é da equipe.</p>
        <x-button type="button" variant="secondary" icon="search" data-modal-open="#admin-command">Open Quick Search</x-button>
        <x-admin.command :url="route('admin.search')" :groups="[
            'Jogadores' => [['label' => 'Accounts', 'icon' => 'user-search', 'href' => '#'], ['label' => 'Item Search', 'icon' => 'package-search', 'href' => '#']],
            'Suporte' => [['label' => 'Tickets', 'icon' => 'life-buoy', 'href' => '#']],
        ]" />
    </x-panel>

    <x-panel title="Staff position (x-admin.staff-rolle-fields)" icon="shield-user">
        <x-admin.staff-role-fields class="max-w-md" multi-world role="gamemaster" :member-worlds="['auroria']"
            :roles="['admin' => 'Administrator', 'gamemaster' => 'Gamemaster', 'support' => 'Support']"
            :worlds="collect([(object) ['slug' => 'auroria', 'name' => 'Auroria'], (object) ['slug' => 'belaria', 'name' => 'Belaria']])" />
    </x-panel>

    <x-panel title="Staff panel: header, tabs and blocks (x-admin.*)" icon="layout-dashboard">
        <div class="space-y-4 rounded bg-night p-4">
            <x-admin.page-header title="Example Account" :crumbs="['Jogadores' => null, 'Contas' => '#']" description="Page header with stamps, numbers, stocks and tabs.">
                <x-slot:badges><x-badge variant="gold" soft icon="crown">VIP 12 days</x-badge></x-slot:badges>
                <x-slot:actions><x-button size="sm" icon="coins">Ajustar coins</x-button></x-slot:actions>
                <x-slot:meta>
                    <x-admin.meta icon="users"><strong>4</strong> characters</x-admin.meta>
                    <x-admin.meta><x-coin :size="14" /><strong>1.250</strong></x-admin.meta>
                </x-slot:meta>
                <x-slot:tabs>
                    <x-admin.tabs current="overview" :tabs="['overview' => ['label' => 'Resumo', 'href' => '#'], 'payments' => ['label' => 'Payments', 'href' => '#', 'count' => 3]]" />
                </x-slot:tabs>
            </x-admin.page-header>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <x-admin.kpi label="Revenue of the month" icon="trending-up" href="#" hint="12 pedidos pagos">R$ 540,00</x-admin.kpi>
                <x-admin.kpi label="Online players" icon="users" hint="Recorde: 142">87</x-admin.kpi>
                <x-admin.kpi label="Tickets aguardando" icon="life-buoy" href="#" hint="3 for more than 24 h" alert>8</x-admin.kpi>
            </div>

            <x-admin.card title="Pedidos" icon="receipt" flush>
                <x-slot:toolbar>
                    <div class="mr-auto flex flex-wrap gap-1.5">
                        <x-admin.chip href="#" active :count="182">Pagos</x-admin.chip>
                        <x-admin.chip href="#" :count="1" alert>Falta creditar</x-admin.chip>
                    </div>
                    <x-search-bar action="#" placeholder="Request or account" />
                </x-slot:toolbar>
                <x-admin.empty icon="receipt">No requests found with these filters.</x-admin.empty>
                <x-slot:footer><span class="text-[11px] text-muted">Footer (page, buttons)</span></x-slot:footer>
            </x-admin.card>

            <x-admin.card title="Needs attention" icon="bell" flush>
                <x-admin.attention :items="[
                    ['label' => 'Applications paid without credit', 'icon' => 'receipt', 'count' => 2, 'href' => '#', 'variant' => 'danger'],
                    ['label' => 'Auctions held in Processing', 'icon' => 'store', 'count' => 0, 'href' => '#', 'variant' => 'warning'],
                ]" />
            </x-admin.card>

            <div class="rt-admin-savebar"><x-button variant="success" icon="save">Save Changes</x-button></div>
        </div>
    </x-panel>

    <x-panel title="Request and auction situation (x-shop.order-status, x-bazaar.status)" icon="tag">
        <div class="flex flex-wrap items-center gap-2">
            <x-shop.order-status :order="new \App\Models\ShopOrder(['status' => 'paid', 'coins' => 250])" />
            <x-shop.order-status :order="new \App\Models\ShopOrder(['status' => 'pending'])" />
            @foreach ([0, 1, 2, 3, 4] as $status)<x-bazaar.status :status="$status" />@endforeach
        </div>
    </x-panel>

    <x-panel title="Top site warning (x-site-notice)" icon="megaphone">
        <div class="space-y-2">
            <x-site-notice preview :notice="['key' => '1-1', 'message' => 'Maintenance today at 6:00 a.m. The server will be back around 7:00.', 'type' => 'warning', 'icon' => 'triangle-alert', 'alert' => 'warning', 'link_url' => '/news', 'link_label' => 'Learn more', 'dismissible' => true]" />
            <x-site-notice preview :notice="['key' => '2-1', 'message' => 'Server\'s off-line.', 'type' => 'danger', 'icon' => 'octagon-alert', 'alert' => 'error', 'link_url' => null, 'link_label' => null, 'dismissible' => false]" />
            <x-site-notice preview :notice="['key' => '3-1', 'message' => 'XP event doubled this weekend!', 'type' => 'success', 'icon' => 'sparkles', 'alert' => 'success', 'link_url' => null, 'link_label' => null, 'dismissible' => true]" />
        </div>
    </x-panel>

    <x-panel title="Change of balance of coins (x-admin.coin-change)" icon="coins">
        <div class="flex flex-wrap gap-4 text-sm">
            <x-admin.coin-change :amount="1500" type="Transferíveis" />
            <x-admin.coin-change :amount="-300" />
        </div>
    </x-panel>

    <x-panel title="Extrato e ajuste de coins (x-admin.coin-ledger, x-admin.coin-adjust-form)" icon="coins">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[2fr_1fr]">
            <x-admin.coin-ledger :rows="collect([
                (object) ['timestamp' => now(), 'account_id' => 1, 'account_name' => 'tester', 'description' => 'Website store: request #12', 'coin_type' => 3, 'type' => 1, 'amount' => 250],
                (object) ['timestamp' => now(), 'account_id' => 1, 'account_name' => 'tester', 'description' => 'Character Auction bid reserve (Sir Test)', 'coin_type' => 3, 'type' => 2, 'amount' => 900],
            ])" />
            <x-admin.coin-adjust-form />
        </div>
    </x-panel>

    <x-panel title="Account under review (x-account.freeze-notice)" icon="snowflake">
        <x-account.freeze-notice :freeze="new \App\Models\AccountFreeze(['level' => 'full', 'ticket_id' => null])" />
        <x-account.freeze-notice :freeze="new \App\Models\AccountFreeze(['level' => 'economy', 'ticket_id' => null])" />
    </x-panel>

    <x-panel title="Account (x-account.requirements-notice)" icon="list-checks">
        <x-account.requirements-notice :requirements="collect([
            new \App\Models\AccountRequirement(['type' => 'rename_character', 'player_name' => 'Xx Matador Xx', 'status' => 'pending', 'due_at' => now()->addDays(3)]),
            new \App\Models\AccountRequirement(['type' => 'enable_two_factor', 'status' => 'pending', 'due_at' => now()->subDay()]),
        ])" />
    </x-panel>

    <x-panel title="Achievement by degree (x-account.achievement-group)" icon="trophy">
        <form data-max-checked="5">
            <x-account.achievement-group :grade="2" :selected="['Alumni']" :per-page="2" :items="[
                ['name' => 'Alumni', 'description' => 'Graduado da Academia de Edron.', 'secret' => false, 'unlocked' => true],
                ['name' => 'Castlemania', 'description' => 'You read the vampire journals.', 'secret' => true, 'unlocked' => true],
                ['name' => 'Culinary Master', 'description' => 'Mestre da cozinha.', 'secret' => false, 'unlocked' => false],
            ]" />
        </form>
    </x-panel>
    <x-panel title="Char Bazaar (x-bazaar.*)" icon="gavel">
        <x-bazaar.range label="Level" name="level" :min="100" class="mb-3 text-xs" />
        <x-bazaar.tabs :tabs="['general' => ['Geral', 'layout-dashboard'], 'items' => ['Items', 'backpack']]" active="general" url="#">
            <div class="space-y-3">
                <x-bazaar.stats :rows="['Pontos de Vida' => 10055, 'Blessings' => '6/8']">
                    <x-bazaar.skill-bar name="Magic Level" :level="12" :percent="3.5" magic />
                    <x-bazaar.skill-bar name="Sword Fighting" :level="98" :percent="41.27" />
                </x-bazaar.stats>
                <x-bazaar.cosmetics title="Outfits" :items="[['name' => 'Citizen', 'addons' => 3], ['name' => 'Hunter', 'addons' => 1], ['name' => 'Mage', 'addons' => 0]]" />
                <x-bazaar.cosmetics title="Montarias" icon="footprints" :items="['Widow Queen', 'Racing Bird']" empty="None." />
                <x-bazaar.item-grid label="Total single items" :items="[['name' => 'Gold Coin', 'count' => 150], ['name' => 'Magic Plate Armor', 'count' => 1], ['name' => 'Mana Potion', 'count' => 42]]" :total="3" search="demo_items" :keep="['tab' => 'items']" />
            </div>
        </x-bazaar.tabs>
    </x-panel>
    <x-panel title="War (x-guild-war.*)" icon="swords">
        <x-guild-war.invite :war="(object) ['frags_limit' => 100, 'duration_days' => 30, 'start' => now()->subHours(5)->locale('en'), 'expires' => now()->addHours(67)->locale('en')]" opponent="Demo Guild">
            <x-button variant="success" size="sm" icon="check">Aceitar</x-button>
            <x-button variant="danger" size="sm" icon="x">Recusar</x-button>
        </x-guild-war.invite>
    </x-panel>
    <x-panel title="Changelog (x-changelog.*)" icon="scroll-text">
        @php
            $demoClient = new \App\Models\Changelog(['type' => 'client', 'version' => 'v1.002', 'entries' => "First amendment: \n Second amendment: \n Third amendment.", 'published_at' => now()]);
            $demoClient->id = 900001;
            $demoServer = new \App\Models\Changelog(['type' => 'server', 'version' => 'v2.1', 'entries' => "Item one. \n Item two. \n Item three.", 'published_at' => now()->subWeek()]);
            $demoServer->id = 900002;
        @endphp
        <div class="mb-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
            <x-changelog.latest type="client" :release="$demoClient" />
            <x-changelog.latest type="server" />
        </div>
        <div class="space-y-3">
            <x-changelog.release :release="$demoClient" latest />
            <x-changelog.release :release="$demoServer" :preview="2" />
        </div>
    </x-panel>
@endsection
