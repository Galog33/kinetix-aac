@extends('layouts.app')

@section('title', $title)

@section('content')
    <x-panel :title="$title" icon="hourglass">
        <x-card class="text-center py-8">
            <h2 class="text-sm font-bold uppercase tracking-wide" style="font-family:var(--font-medieval)">{{ __('Em breve') }}</h2>
            <p class="mt-2 text-xs text-muted">{{ __('Esta página ainda está em desenvolvimento.') }}</p>
        </x-card>
    </x-panel>
@endsection
