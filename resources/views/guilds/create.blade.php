@extends('layouts.app')

@section('title', 'Create Guild')

@section('content')
    <x-panel title="Create Guild" icon="shield">
        <a href="{{ route('guilds') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Back to Guilds</a>

        <x-card as="form" method="POST" action="{{ route('guilds.store') }}" class="space-y-4">
            @csrf
            <x-field name="name" label="Guild Name" icon="shield" maxlength="29" autocomplete="off" required autofocus
                     hint="It should start with a letter and have only letters, numbers and spaces." />

            <x-field name="world" label="World" :value="$gameWorld->name" disabled />

            @if ($characters->isEmpty())
                <div>
                    <x-form.label>Leader</x-form.label>
                    <x-alert type="error" icon="file-warning">You have no characters available. The leader cannot be in another guild.</x-alert>
                    <x-form.error name="leader" />
                </div>
            @else
                <x-form-select name="leader" label="Leader" required>
                    @foreach ($characters as $c)<option value="{{ $c->id }}" @selected((int) old('leader') === $c->id)>{{ $c->name }} (level {{ $c->level }})</option>@endforeach
                </x-form-select>
            @endif

            <x-field name="password" label="Account Password" type="password" icon="lock" autocomplete="current-password" required hint="The password is required to create the guild." />

            <x-button size="lg" block :disabled="$characters->isEmpty()">Create Guild</x-button>
        </x-card>

        <div class="mt-3 text-[11px]">
            <p class="font-semibold">Rules:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                <li>The leader cannot be a member of another guild.</li>
                <li>The leader must have at least level {{ config('ot.guilds.min_level', 8) }}.</li>
                <li>O líder precisa estar fora do jogo; a guilda aparece no jogo no próximo login.</li>
            </ul>
        </div>
    </x-panel>
@endsection
