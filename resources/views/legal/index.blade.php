@extends('layouts.app')

@section('title', 'Legal Documents')

@section('content')
    <x-panel title="Legal Documents" icon="file-text">
        <p class="text-xs">On this page you can review at any time all the current legal documents of {{ config('ot.name') }}.</p>
    </x-panel>

    <x-panel title="Documents Available" icon="book-open">
        <div class="space-y-2">
            @foreach ($documents as $slug => $doc)
                <a href="{{ route('legal.show', $slug) }}" class="lg-doc group">
                    <span class="lg-docIcon"><x-icon :name="$doc['icon'] ?? 'file-text'" class="w-4 h-4" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-medium group-hover:text-link">{{ $doc['title'] }}</span>
                        <span class="mt-0.5 block text-xs text-muted">{{ $doc['description'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </x-panel>
@endsection
