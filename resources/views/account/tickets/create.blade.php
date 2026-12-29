@extends('layouts.app')

@section('title', 'Create Support Ticket')

@section('content')
    <x-panel title="Create Support Ticket" icon="ticket">
        <x-slot:actions>
            <x-button size="sm" :href="route('support')">Back to Tickets</x-button>
        </x-slot:actions>

        <p class="mb-3 text-xs">Please describe your problem in detail. Our support staff will respond as soon as possible.</p>

        @if ($atLimit)
            <x-alert type="warning" class="mb-3">You already have. {{ $maxOpen }} Tickets in progress. Wait for the answer or close one of them before opening another.</x-alert>
        @endif

        <form method="POST" action="{{ route('account.tickets.store') }}" enctype="multipart/form-data" class="space-y-4" data-ticket-form>
            @csrf

            <fieldset>
                <x-form.label mark="required">Category</x-form.label>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                    @foreach (\App\Models\Ticket::CATEGORY_INFO as $key => [$label, $desc])
                        <x-form.choice name="category" :value="$key" :title="$label" :description="$desc" :checked="$category === $key" />
                    @endforeach
                </div>
                <x-form.error name="category" />
                <p class="mt-2 text-[10px] text-muted">
                    Quer ser tutor? <a href="{{ route('account.tutor') }}" class="rt-link">Run here.</a>.
                    Live on the server? <a href="{{ route('account.twitch') }}" class="rt-link">Programa de parceiros da Twitch</a>.
                </p>
            </fieldset>

            <x-support.known-issues :issues="$knownIssues" by-category />

            @foreach (\App\Models\Ticket::CATEGORY_HELP as $key => $help)
                <x-alert type="info" icon="lightbulb" data-show-for="{{ $key }}">
                    {{ $help[0] }}
                    @isset($help[1])<a href="{{ route($help[1], $help[3] ?? []) }}" class="rt-link font-semibold">{{ $help[2] }}</a>@endisset
                </x-alert>
            @endforeach

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" data-show-for="report">
                <x-field name="reported_name" label="Character reported" icon="user-x" mark="required" maxlength="30" required
                    placeholder="Character's exact name" hint="The staff doesn't report the punishment applied." />
                <x-form-select name="violation" label="Type of violation" icon="gavel" mark="required" required
                    :options="\App\Models\Ticket::VIOLATIONS" placeholder="Select..." />
                <x-field name="occurred_at" type="datetime-local" label="♪ When it happened ♪" icon="calendar-clock" mark="required" required
                    :max="now()->format('Y-m-d\TH:i')" hint="Approximate date and time (brasilia time)." />
            </div>

            <div class="grid grid-cols-1 gap-3" data-show-for="bug map">
                <x-field name="location" label="Place in the game" icon="map-pin" maxlength="120"
                    placeholder="City, Hunt or coordinated (e.g.: 32369, 32241, 7)" hint="Required Error in Map." />
                <x-textarea name="steps" label="How to play" mark="optional" rows="3" maxlength="1000"
                    placeholder="I went up to... 2. I used... 3." />
            </div>

            <div data-show-for="payment">
                @if ($orders->isEmpty())
                    <x-alert type="info">No requests found in your account. Describe the payment in the message (date, value and form of payment).</x-alert>
                @else
                    <x-form-select name="shop_order_id" label="Pedido" icon="receipt" mark="optional" :options="$orders->all()"
                        placeholder="Select the order..." hint="Choosing the request speeds up the conference." />
                @endif
            </div>

            <div data-show-for="appeal">
                @if ($punishments['ban'])
                    <x-alert type="warning" title="Existing penalty">
                        {{ $punishments['ban']->reason }} — since <x-date :value="$punishments['ban']->banned_at" />,
                        {{ $punishments['ban']->until ? 'until '.$punishments['ban']->until->format('d/m/Y H:i') : 'permanente' }}.
                    </x-alert>
                @elseif ($punishments['history']->isNotEmpty())
                    <x-alert type="info">Your account has no punishment in effect. <x-date :value="$punishments['history']->first()->banned_at" format="date" />: {{ $punishments['history']->first()->reason }}.</x-alert>
                @else
                    <x-alert type="info">Your account has no registered punishments. If a character has been punished in the game, please enter the name and date in the message.</x-alert>
                @endif
                <p class="mt-1 text-[10px] text-muted">Explain with education why punishment should be reviewed. Offensive contests are closed without response.</p>
            </div>

            <x-form-select name="character_name" label="Link Character" :mark="$characters->isNotEmpty() ? 'required' : null"
                :options="$characters->all()" placeholder="Select a character..." :required="$characters->isNotEmpty()"
                hint="Linking a character helps us serve it faster." />

            <x-field name="subject" label="Title" mark="required" minlength="4" maxlength="78" placeholder="Brief description of your problem" required data-count="#subject-count">
                <x-slot:hint><span class="flex justify-between"><span>Minimum 4 characters</span><span id="subject-count">0/78</span></span></x-slot:hint>
            </x-field>

            <x-textarea name="body" label="Message" mark="required" rows="9" minlength="10" maxlength="5000" placeholder="Describe what happened when (date and time) and where in the game." required
                hint="Minimum 10 characters. Never enter your password to the staff." />

            <x-ticket.attach />

            <div class="flex items-center justify-end gap-3 border-t border-line pt-3">
                <a href="{{ route('support') }}" class="text-xs hover:underline">Cancel</a>
                <x-button icon="arrow-right">Send Ticket</x-button>
            </div>
        </form>
    </x-panel>
@endsection
