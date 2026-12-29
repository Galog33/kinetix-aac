@extends('layouts.app')

@section('title', __('Guia para iniciantes'))

@php
    $name = config('ot.name');
    $vocations = [
        ['Knight', 'swords', __('Combate corpo a corpo, muita vida e defesa.'), [__('Treine skills de arma e shielding desde cedo.'), __('Use magias de área como exori em grupos de criaturas.'), __('Mantenha o equipamento de defesa sempre atualizado.')]],
        ['Paladin', 'zap', __('Ataque à distância com bom equilíbrio entre vida e mana.'), [__('Divida o treino entre distance e shielding.'), __('Leve munição de sobra para cada hunt.'), __('Aprenda a manter distância das criaturas enquanto ataca.')]],
        ['Sorcerer', 'sparkles', __('Magia de ataque com dano alto e pouca defesa.'), [__('Suba o magic level para aumentar o dano.'), __('Escolha o elemento conforme a fraqueza da criatura.'), __('Nunca saia de casa sem mana potions.')]],
        ['Druid', 'book-open', __('Magia da natureza e cura, essencial em grupos.'), [__('Domine as magias de cura, inclusive a de curar outros jogadores.'), __('Gelo e terra são o seu dano principal.'), __('Em times, a sua prioridade é manter o grupo vivo.')]],
        ['Monk', 'award', __('Artes marciais com ataques desarmados e cura própria.'), [__('Treine fist fighting e magic level juntos.'), __('Alterne ataques e magias de cura conforme a hunt.'), __('Aproveite a mobilidade para controlar as criaturas.')]],
    ];
@endphp

@section('content')
    <x-panel title="{{ __('Guia para Iniciantes') }}" icon="book-open">
        <p class="text-xs">{{ __('Bem-vindo ao') }} {{ $name }}{{ __('! Este guia mostra o caminho para começar a sua aventura.') }}</p>
        <p class="mt-2 text-xs">{{ __('Antes de começar, confira as rates do servidor, o mundo e as regras do jogo.') }}</p>
        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs">
            <a href="{{ route('serverinfo') }}" class="rt-link underline">{{ __('Rates e informações do servidor') }}</a>
            <a href="{{ route('worlds') }}" class="rt-link underline">{{ __('Mundos do jogo') }}</a>
            <a href="{{ route('legal.show', 'rules') }}" class="rt-link underline">{{ __('Regras do jogo') }}</a>
        </div>
    </x-panel>

    <x-panel :title="__('Passo 1: Baixar o Client')" icon="download">
        <p class="mb-3 text-xs">{{ __('Baixe o client do') }} {{ $name }} {{ __('para Windows e extraia em uma pasta do seu computador.') }}</p>
        <x-button variant="success" icon="download" :href="route('download')">{{ __('Baixar Client') }}</x-button>
    </x-panel>

    <x-panel title="{{ __('Passo 2: Criar uma Conta') }}" icon="user-plus">
        <p class="mb-2 text-xs">{{ __('Crie a sua conta no site. Você vai precisar de:') }}</p>
        <ul class="mb-3 list-disc space-y-1 pl-5 text-xs">
            <li>{{ __('Um endereço de e-mail válido') }}</li>
            <li>{{ __('Um nome de conta único') }}</li>
            <li>{{ __('Uma senha forte') }}</li>
        </ul>
        @guest
            <x-button icon="user-plus" :href="route('register')">{{ __('Criar Conta') }}</x-button>
        @else
            <x-button icon="user-plus" :href="route('account.characters.create')">{{ __('Criar Personagem') }}</x-button>
        @endguest
    </x-panel>

    <x-panel title="{{ __('Passo 3: Escolher sua Vocação') }}" icon="users">
        <p class="mb-3 text-xs">{{ __('Ao chegar ao level 8, você escolhe uma das vocações:') }}</p>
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
        <x-panel title="{{ __('Passo 4: Explorar o Mundo') }}" icon="map">
            <p class="mb-2 text-xs">{{ __('Depois de escolher a vocação, conheça as principais cidades:') }}</p>
            <ul class="space-y-1 text-xs">
                @foreach (config('ot.guide.cities') as [$city, $about])
                    <li class="flex gap-2"><span class="text-muted">•</span><span><strong>{{ $city }}</strong> - {{ $about }}</span></li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    <x-panel title="{{ __('Dicas Úteis') }}" icon="sparkles">
        <ul class="space-y-1.5 text-xs">
            @foreach ([__('Leve sempre supplies (potions e runas) quando for caçar.'), __('Entre em uma guilda para fazer amigos e conseguir ajuda.'), __('Pegue a recompensa diária todos os dias.')] as $tip)
                <li class="flex gap-2"><span class="font-bold text-success">✓</span>{{ $tip }}</li>
            @endforeach
            @php $discord = config('ot.links.discord'); @endphp
            <li class="flex gap-2"><span class="font-bold text-success">✓</span><span>{{ __('Entre no nosso') }} @if ($discord && $discord !== '#')<a href="{{ $discord }}" target="_blank" rel="noopener noreferrer" class="rt-link underline">Discord</a>@else Discord @endif {{ __('para tirar dúvidas com a comunidade.') }}</span></li>
        </ul>
    </x-panel>

    <x-panel title="{{ __('Dicas por Vocação') }}" icon="award">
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
