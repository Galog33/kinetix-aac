@extends('layouts.app')

@section('title', 'Beginners\' Guide')

@php
    $name = config('ot.name');
    $vocations = [
        ['Knight', 'swords', 'Fight body-to-body, a lot of life and defense.', ['Train gun skills and shielding since early.', 'Use area magic as exori in groups of creatures.', 'Keep the defense equipment up to date.']],
        ['Paladin', 'zap', 'Distance attack with good balance between life and mana.', ['Divide the training between distance and shielding.', 'Get plenty of ammo for every Hunt.', 'Learn to keep distance from creatures while attacking.']],
        ['Sorcerer', 'sparkles', 'Attack magic with high damage and low defense.', ['Raise your magic level to deal more damage.', 'Choose the element according to the weakness of the creature.', 'Always take mana potions with you.']],
        ['Druid', 'book-open', 'Magic of nature and healing, essential in groups.', ['Master the healing spells, including the healing of other players.', 'Ice and earth are your main damage.', 'In teams, your priority is to keep the group alive.']],
        ['Monk', 'award', 'Martial arts with unarmed attacks and their own healing.', ['Train fist fighting and magic level together.', 'Toggle attacks and healing spells according to the Hunt.', 'Use your mobility to control creatures.']],
    ];
@endphp

@section('content')
    <x-panel title="Beginner Guide" icon="book-open">
        <p class="text-xs">Welcome to {{ $name }}This guide shows the way to begin your adventure.</p>
        <p class="mt-2 text-xs">Before you start, check the server rates, the world and the rules of the game.</p>
        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs">
            <a href="{{ route('serverinfo') }}" class="rt-link underline">Rates and server information</a>
            <a href="{{ route('worlds') }}" class="rt-link underline">Game worlds</a>
            <a href="{{ route('legal.show', 'rules') }}" class="rt-link underline">Game rules</a>
        </div>
    </x-panel>

    <x-panel title="Step 1: Download the Client" icon="download">
        <p class="mb-3 text-xs">Download the {{ $name }} client for Windows and extract it to a folder on your computer.</p>
        <x-button variant="success" icon="download" :href="route('download')">Download Client</x-button>
    </x-panel>

    <x-panel title="Step 2: Create an Account" icon="user-plus">
        <p class="mb-2 text-xs">Create your account on the site. You will need:</p>
        <ul class="mb-3 list-disc space-y-1 pl-5 text-xs">
            <li>A valid e-mail address</li>
            <li>A unique account name</li>
            <li>A strong password</li>
        </ul>
        @guest
            <x-button icon="user-plus" :href="route('register')">Create Account</x-button>
        @else
            <x-button icon="user-plus" :href="route('account.characters.create')">Create Character</x-button>
        @endguest
    </x-panel>

    <x-panel title="Step 3: Choose Your Vocation" icon="users">
        <p class="mb-3 text-xs">Upon reaching level 8, you choose one of the vocations:</p>
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($vocations as [$voc, $ico, $desc])
                <x-card compact>
                    <p class="flex items-center gap-1.5 text-xs font-semibold"><x-icon :name="$ico" class="w-3.5 h-3.5" />{{ $voc }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">{{ $desc }}</p>
                </x-card>
            @endforeach
        </div>
    </x-panel>

    @if (config('ot.guide.cities'))
        <x-panel title="Step 4: Explore the World" icon="map">
            <p class="mb-2 text-xs">After choosing your vocation, get to know the main cities:</p>
            <ul class="space-y-1 text-xs">
                @foreach (config('ot.guide.cities') as [$city, $about])
                    <li class="flex gap-2"><span class="text-muted">•</span><span><strong>{{ $city }}</strong> - {{ $about }}</span></li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    <x-panel title="Useful Tips" icon="sparkles">
        <ul class="space-y-1.5 text-xs">
            @foreach (['Always take supplies (points and runes) when you go hunting.', 'Get into a guild to make friends and get help.', 'Take the daily reward every day.'] as $tip)
                <li class="flex gap-2"><span class="font-bold text-success">✓</span>{{ $tip }}</li>
            @endforeach
            @php $discord = config('ot.links.discord'); @endphp
            <li class="flex gap-2"><span class="font-bold text-success">✓</span><span>Join our @if ($discord && $discord !== '#')<a href="{{ $discord }}" target="_blank" rel="noopener noreferrer" class="rt-link underline">Discord</a>@else Discord @endif to get help from the community.</span></li>
        </ul>
    </x-panel>

    <x-panel title="Vocation Tips" icon="award">
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($vocations as [$voc, $ico, , $tips])
                <div>
                    <p class="mb-1 text-xs font-semibold">{{ $voc }}</p>
                    <ul class="list-disc space-y-0.5 pl-5 text-[11px]">@foreach ($tips as $tip)<li>{{ $tip }}</li>@endforeach</ul>
                </div>
            @endforeach
        </div>
    </x-panel>
@endsection
