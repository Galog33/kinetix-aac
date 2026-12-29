@extends('layouts.app')

@section('title', 'Account Badges')

@php
    $groups = ['age' => 'Account Age', 'loyalty' => 'Loyalty', 'levels' => 'Total Levels', 'vocations' => 'All Vocations', 'tournament' => 'Torneios'];
@endphp

@section('content')
    <x-panel title="Account Badges" icon="award">
        <x-slot:actions><a href="{{ route('account.manage') }}" class="lg-back"><x-icon name="arrow-right" class="w-3 h-3 rotate-180" />Back</a></x-slot:actions>
        <p class="text-xs">Marked badges appear when other players are looking for one of their characters. They are unlocked with the same rules as the game (Cyclopedia).</p>
        <p class="mt-1 text-[11px] text-muted">Desbloqueadas: {{ count($unlocked) }} of {{ count(\App\Support\AccountBadges::BADGES) }}.</p>
    </x-panel>

    <form method="POST" action="{{ route('account.badges') }}">
        @csrf
        @foreach ($groups as $type => $label)
            <x-panel :title="$label">
                @foreach (\App\Support\AccountBadges::BADGES as $id => [$name, $badgeType, , $desc])
                    @continue($badgeType !== $type)
                    @php $isUnlocked = in_array($id, $unlocked, true); @endphp
                    <label @class(['bd-row', 'is-locked' => ! $isUnlocked])>
                        <span class="bd-icon"><x-icon :name="$isUnlocked ? 'award' : 'lock'" class="w-4 h-4" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium">{{ $name }}</span>
                            <span class="block text-xs text-muted">{{ $desc }}</span>
                        </span>
                        @if ($isUnlocked)
                            <x-checkbox name="visible[]" :value="$id" :checked="! in_array($id, $hidden, true)">Show</x-checkbox>
                        @else
                            <span class="text-[11px] text-muted">Blocked</span>
                        @endif
                    </label>
                @endforeach
            </x-panel>
        @endforeach

        <div class="flex justify-center gap-2">
            <x-button :disabled="! $unlocked">Save</x-button>
            <x-button variant="secondary" :href="route('account.manage')">Cancel</x-button>
        </div>
    </form>
@endsection
