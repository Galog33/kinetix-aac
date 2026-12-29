@extends('layouts.app')

@section('title', 'Create New Character')

@section('content')
    <x-panel title="Create New Character" icon="user">
        <a href="{{ route('account') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Back to My Account</a>

        @if ($limitReached)
            <x-card class="text-xs">You already have. {{ $count }} of {{ $max }} characters allowed in this account. Delete one character to create another.</x-card>
        @else
            <form method="POST" action="{{ route('account.characters.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-field name="name" label="Character Name" icon="user" maxlength="29" autocomplete="off" required autofocus placeholder="Ex: Knight Hero" />
                    <x-form-select name="sex" label="Sex" icon="users" :options="['male' => 'Male', 'female' => 'Female']" selected="male" />
                </div>

                <div>
                    <span class="rt-label"><span class="flex items-center gap-1"><x-icon name="book-open" class="w-3 h-3" />World</span></span>
                    <div class="mb-2 flex flex-wrap gap-2">
                        <x-select class="w-auto" disabled title="The server has a single world"><option>{{ $world['pvp'] }}</option></x-select>
                    </div>
                    <div class="rt-input flex items-center gap-2 bg-parchment">
                        <x-icon name="shield-check" class="w-3.5 h-3.5 text-success" />
                        <span class="font-semibold">{{ $world['name'] }}</span>
                        <span class="text-[10px] text-muted">(<x-number :value="$world['online']" /> online)</span>
                    </div>
                </div>

                <x-card class="text-[11px]">
                    <p class="mb-1.5 flex items-center gap-1 font-semibold"><x-icon name="book-open" class="w-3 h-3" />{{ $world['name'] }}</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1">
                        <p class="flex justify-between gap-2"><span class="text-muted">Online Players:</span><span class="flex items-center gap-1"><x-icon name="users" class="w-3 h-3" /><x-number :value="$world['online']" /></span></p>
                        <p class="flex justify-between gap-2"><span class="text-muted">PvP Type:</span><x-world.pvp-badge :type="$world['pvp']" /></p>
                        <p class="flex justify-between gap-2"><span class="text-muted">Location:</span><span>{{ $world['location'] }}</span></p>
                        <p class="flex justify-between gap-2"><span class="text-muted">Status:</span><x-online-dot :online="$world['up']" label offline-tone="danger" /></p>
                        @if ($world['created'])<p class="flex justify-between gap-2"><span class="text-muted">Date Created:</span><span class="flex items-center gap-1"><x-icon name="calendar" class="w-3 h-3" /><x-date :value="$world['created']" format="M. \d\e Y" /></span></p>@endif
                    </div>
                </x-card>

                <p class="text-[10px] text-muted">Names must contain 2 to 29 letters and up to 3 words, each starting with a capital letter. Characters start without a vocation, which you choose in the game. Characters on this account: {{ $count }} / {{ $max }}.</p>

                <div class="grid grid-cols-2 gap-3 border-t border-line pt-3">
                    <x-button variant="secondary" size="lg" block :href="route('account')">Cancel</x-button>
                    <x-button size="lg" block>Create Character</x-button>
                </div>
            </form>
        @endif
    </x-panel>
@endsection
