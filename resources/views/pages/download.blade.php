@extends('layouts.app')

@section('title', __('Download do cliente para Windows'))

@php
    $url = config('ot.download.client_url');
    $size = config('ot.download.client_size');
@endphp

@section('content')
    <x-panel :title="__('Download')" icon="download">
        <p class="mb-3 text-xs">{{ __('O cliente do') }} {{ config('ot.name') }} {{ __('está disponível para Windows. Baixe, extraia e entre com a sua conta.') }}</p>

        <div class="dl-card">
            <span class="dl-icon"><img src="/images/brand/icon.png" alt="" class="w-9 h-9"></span>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold">{{ __('Cliente') }} {{ config('ot.name') }}</p>
                <p class="text-[10px] text-muted">{{ __('Windows 10/11 · 64 bits · Versão') }} {{ config('ot.client_version') }}@if ($size) · {{ $size }}@endif</p>
                <p class="mt-1 text-[11px]">{{ __('O cliente do jogo para o mundo') }} {{ $gameWorld->name }}.</p>
            </div>
            @if ($url)
                <x-button variant="success" size="lg" icon="download" :href="$url" rel="nofollow">{{ __('Baixar para Windows') }}</x-button>
            @else
                <x-button size="lg" disabled href="#">{{ __('Indisponível') }}</x-button>
            @endif
        </div>
        @unless ($url)
            <p class="mt-2 text-center text-[10px] text-muted">{{ __('O link do cliente ainda não foi publicado.') }}</p>
        @endunless

        <ol class="mt-4 list-decimal space-y-1 pl-5 text-xs">
            <li>{{ __('Baixe o arquivo e extraia em uma pasta (ex.:') }} <span class="font-mono">C:\Games\{{ config('ot.name') }}</span>).</li>
            <li>{{ __('Abra o executável do cliente.') }}</li>
            <li>{{ __('Entre com o e-mail ou nome da conta e a senha. Ainda não tem conta?') }} <a href="{{ route('register') }}" class="rt-link">{{ __('Crie uma aqui') }}</a>.</li>
        </ol>
    </x-panel>

    <x-panel :title="__('Requisitos do Sistema')" icon="settings">
        <x-table scroll>
                <thead><tr><th>Item</th><th>{{ __('Mínimo') }}</th><th>{{ __('Recomendado') }}</th></tr></thead>
                <tbody>
                    @foreach (config('ot.download.requirements') as [$item, $min, $rec])
                        <tr><td class="font-semibold">{{ $item }}</td><td>{{ $min }}</td><td>{{ $rec }}</td></tr>
                    @endforeach
                </tbody>
            </x-table>
    </x-panel>
@endsection
