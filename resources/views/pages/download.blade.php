@extends('layouts.app')

@section('title', 'Download Client for Windows')

@php
    $url = config('ot.download.client_url');
    $size = config('ot.download.client_size');
@endphp

@section('content')
    <x-panel title="Download" icon="download">
        <p class="mb-3 text-xs">The client of the {{ config('ot.name') }} is available for Windows. Download, extract and sign in with your account.</p>

        <div class="dl-card">
            <span class="dl-icon"><img src="/images/brand/icon.png" alt="" class="w-9 h-9"></span>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold">Client {{ config('ot.name') }}</p>
                <p class="text-[10px] text-muted">Windows 10/11 · 64 bits · Version {{ config('ot.client_version') }}@if ($size) · {{ $size }}@endif</p>
                <p class="mt-1 text-[11px]">The customer of the game to the world {{ $gameWorld->name }}.</p>
            </div>
            @if ($url)
                <x-button variant="success" size="lg" icon="download" :href="$url" rel="nofollow">Download for Windows</x-button>
            @else
                <x-button size="lg" disabled href="#">Unavailable</x-button>
            @endif
        </div>
        @unless ($url)
            <p class="mt-2 text-center text-[10px] text-muted">The client link has not yet been published.</p>
        @endunless

        <ol class="mt-4 list-decimal space-y-1 pl-5 text-xs">
            <li>Download the file and extract it in a folder (e.g.: <span class="font-mono">C:\Games\{{ config('ot.name') }}</span>).</li>
            <li>Open the client executable.</li>
            <li>Enter the email address or account name and password. Still no account? <a href="{{ route('register') }}" class="rt-link">Create one here</a>.</li>
        </ol>
    </x-panel>

    <x-panel title="System Requirements" icon="settings">
        <x-table scroll>
                <thead><tr><th>Item</th><th>Minimum</th><th>Recomendado</th></tr></thead>
                <tbody>
                    @foreach (config('ot.download.requirements') as [$item, $min, $rec])
                        <tr><td class="font-semibold">{{ $item }}</td><td>{{ $min }}</td><td>{{ $rec }}</td></tr>
                    @endforeach
                </tbody>
            </x-table>
    </x-panel>
@endsection
