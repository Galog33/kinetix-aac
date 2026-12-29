@extends('layouts.app')

@section('title', __('Criar Novo Personagem'))

@section('content')
    <x-panel title="{{ __('Criar Novo Personagem') }}" icon="user">
        <a href="{{ route('account') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />{{ __('Voltar para Minha Conta') }}</a>

        @if ($limitReached)
            <x-card class="text-xs">{{ __('Você já tem') }} {{ $count }} {{ __('de') }} {{ $max }} {{ __('personagens permitidos nesta conta. Exclua um personagem para criar outro.') }}</x-card>
        @else
            <form method="POST" action="{{ route('account.characters.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-field name="name" label="{{ __('Nome do Personagem') }}" icon="user" maxlength="29" autocomplete="off" required autofocus :placeholder="__('Ex: Knight Hero')" />
                    <x-form-select name="sex" label="{{ __('Sexo') }}" icon="users" :options="['male' => __('Masculino'), 'female' => __('Feminino')]" selected="male" />
                </div>

                <div>
                    <span class="rt-label"><span class="flex items-center gap-1"><x-icon name="book-open" class="w-3 h-3" />{{ __('Mundo') }}</span></span>
                    <div class="mb-2 flex flex-wrap gap-2">
                        <x-select class="w-auto" disabled title="{{ __('O servidor tem um único mundo') }}"><option>{{ $world['pvp'] }}</option></x-select>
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
                        <p class="flex justify-between gap-2"><span class="text-muted">{{ __('Jogadores Online:') }}</span><span class="flex items-center gap-1"><x-icon name="users" class="w-3 h-3" /><x-number :value="$world['online']" /></span></p>
                        <p class="flex justify-between gap-2"><span class="text-muted">{{ __('Tipo de PvP:') }}</span><x-world.pvp-badge :type="$world['pvp']" /></p>
                        <p class="flex justify-between gap-2"><span class="text-muted">{{ __('Localização:') }}</span><span>{{ $world['location'] }}</span></p>
                        <p class="flex justify-between gap-2"><span class="text-muted">Status:</span><x-online-dot :online="$world['up']" label offline-tone="danger" /></p>
                        @if ($world['created'])<p class="flex justify-between gap-2"><span class="text-muted">{{ __('Data de Criação:') }}</span><span class="flex items-center gap-1"><x-icon name="calendar" class="w-3 h-3" /><x-date :value="$world['created']" format="M. \d\e Y" /></span></p>@endif
                    </div>
                </x-card>

                <p class="text-[10px] text-muted">{{ __('Nome de 2 a 29 letras, até 3 palavras, cada uma começando com maiúscula. O personagem começa sem vocação; você escolhe a vocação dentro do jogo. Personagens nesta conta:') }} {{ $count }} / {{ $max }}.</p>

                <div class="grid grid-cols-2 gap-3 border-t border-line pt-3">
                    <x-button variant="secondary" size="lg" block :href="route('account')">{{ __('Cancelar') }}</x-button>
                    <x-button size="lg" block>{{ __('Criar Personagem') }}</x-button>
                </div>
            </form>
        @endif
    </x-panel>
@endsection
