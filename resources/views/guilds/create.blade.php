@extends('layouts.app')

@section('title', __('Criar Guilda'))

@section('content')
    <x-panel title="{{ __('Criar Guilda') }}" icon="shield">
        <a href="{{ route('guilds') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />{{ __('Voltar para Guildas') }}</a>

        <x-card as="form" method="POST" action="{{ route('guilds.store') }}" class="space-y-4">
            @csrf
            <x-field name="name" label="{{ __('Nome da Guilda') }}" icon="shield" maxlength="29" autocomplete="off" required autofocus
                     hint="{{ __('Deve começar com uma letra e ter só letras, números e espaços.') }}" />

            <x-field name="world" label="{{ __('Mundo') }}" :value="$gameWorld->name" disabled />

            @if ($characters->isEmpty())
                <div>
                    <x-form.label>{{ __('Líder') }}</x-form.label>
                    <x-alert type="error" icon="file-warning">{{ __('Você não tem personagens disponíveis. O líder não pode estar em outra guilda.') }}</x-alert>
                    <x-form.error name="leader" />
                </div>
            @else
                <x-form-select name="leader" label="{{ __('Líder') }}" required>
                    @foreach ($characters as $c)<option value="{{ $c->id }}" @selected((int) old('leader') === $c->id)>{{ $c->name }} (level {{ $c->level }})</option>@endforeach
                </x-form-select>
            @endif

            <x-field name="password" label="{{ __('Senha da Conta') }}" type="password" icon="lock" autocomplete="current-password" required hint="{{ __('A senha é necessária para criar a guilda.') }}" />

            <x-button size="lg" block :disabled="$characters->isEmpty()">{{ __('Criar Guilda') }}</x-button>
        </x-card>

        <div class="mt-3 text-[11px]">
            <p class="font-semibold">{{ __('Regras:') }}</p>
            <ul class="list-disc pl-5 space-y-0.5">
                <li>{{ __('O líder não pode ser membro de outra guilda.') }}</li>
                <li>{{ __('O líder precisa ter pelo menos level') }} {{ config('ot.guilds.min_level', 8) }}.</li>
                <li>{{ __('O líder precisa estar fora do jogo; a guilda aparece no jogo no próximo login.') }}</li>
            </ul>
        </div>
    </x-panel>
@endsection
