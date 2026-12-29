@extends('layouts.app')

@section('title', 'Changelog')

@section('content')
    <x-panel title="Changelog" icon="scroll-text">
        <p class="mb-3 text-xs">All published updates, newest first. Search the full history or filter by category.</p>
        <p class="mb-3 text-xs text-muted">Current client protocol: {{ config('ot.client_version') }}. Historical Tibia releases are included as upstream references. Kinetix supports its own subset of their features.</p>

        <div class="mb-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
            @foreach ($latest as $key => $release)
                <x-changelog.latest :type="$key" :release="$release" />
            @endforeach
        </div>

        <x-card as="form" method="GET" action="{{ route('changelog') }}" role="search" class="flex flex-col gap-3 text-xs sm:flex-row sm:items-end">
            @if ($type !== '')<input type="hidden" name="type" value="{{ $type }}">@endif
            <div>
                <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-muted" aria-hidden="true">Category</span>
                <x-tabs label="Category" :current="$type" :items="$typeTabs" />
            </div>
            <div class="min-w-0 flex-1">
                <label for="cl-search" class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-muted">Search</label>
                <div class="flex gap-1.5">
                    <x-input type="search" id="cl-search" name="search" :value="$search" maxlength="60" placeholder="Change or version..." class="min-w-0 flex-1" />
                    <x-button size="sm" icon="search" aria-label="Search" />
                </div>
            </div>
        </x-card>
    </x-panel>

    <x-panel :title="($type !== '' ? $types[$type][0] : 'All').' — '.App\Support\DisplayNumber::format($releases->total()).' '.($releases->total() === 1 ? 'update' : 'updates')" icon="list">
        @if ($search !== '')
            <p class="mb-2 text-xs">
                Results for <strong>“{{ $search }}”</strong>.
                <a href="{{ route('changelog', ['type' => $type ?: null]) }}" class="rt-link">Clear search</a>
            </p>
        @endif

        @if ($releases->isEmpty())
            <x-alert type="info">{{ $search !== '' ? 'No updates found for this search.' : 'No updates published yet.' }}</x-alert>
        @else
            <div class="space-y-3">
                @foreach ($releases as $release)
                    <x-changelog.release :release="$release" :latest="in_array($release->id, $latestIds, true)" />
                @endforeach
            </div>
            <x-pagination :paginator="$releases" label="updates" />
        @endif
    </x-panel>
@endsection
