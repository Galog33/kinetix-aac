@extends('layouts.app')

@section('title', 'Changelog')

@section('content')
    <x-panel title="Changelog" icon="scroll-text">
        <p class="mb-3 text-xs">{{ __('Todas as atualizações publicadas, da mais recente para a mais antiga. Busque no histórico completo ou filtre por categoria.') }}</p>

        <div class="mb-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
            @foreach ($latest as $key => $release)
                <x-changelog.latest :type="$key" :release="$release" />
            @endforeach
        </div>

        <x-card as="form" method="GET" action="{{ route('changelog') }}" role="search" class="flex flex-col gap-3 text-xs sm:flex-row sm:items-end">
            @if ($type !== '')<input type="hidden" name="type" value="{{ $type }}">@endif
            <div>
                <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-muted" aria-hidden="true">{{ __('Categoria') }}</span>
                <x-tabs label="{{ __('Categoria') }}" :current="$type" :items="$typeTabs" />
            </div>
            <div class="min-w-0 flex-1">
                <label for="cl-search" class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-muted">{{ __('Buscar') }}</label>
                <div class="flex gap-1.5">
                    <x-input type="search" id="cl-search" name="search" :value="$search" maxlength="60" placeholder="{{ __('Alteração ou versão...') }}" class="min-w-0 flex-1" />
                    <x-button size="sm" icon="search" aria-label="{{ __('Buscar') }}" />
                </div>
            </div>
        </x-card>
    </x-panel>

    <x-panel :title="($type !== '' ? __($types[$type][0]) : __('Todas')).' — '.($releases->total() === 1 ? __(':number atualização', ['number' => App\Support\DisplayNumber::format($releases->total())]) : __(':number atualizações', ['number' => App\Support\DisplayNumber::format($releases->total())]))" icon="list">
        @if ($search !== '')
            <p class="mb-2 text-xs">
                {{ __('Resultados para') }} <strong>“{{ $search }}”</strong>.
                <a href="{{ route('changelog', ['type' => $type ?: null]) }}" class="rt-link">{{ __('Limpar busca') }}</a>
            </p>
        @endif

        @if ($releases->isEmpty())
            <x-alert type="info">{{ $search !== '' ? __('Nenhuma atualização encontrada para essa busca.') : __('Nenhuma atualização publicada ainda.') }}</x-alert>
        @else
            <div class="space-y-3">
                @foreach ($releases as $release)
                    <x-changelog.release :release="$release" :latest="in_array($release->id, $latestIds, true)" />
                @endforeach
            </div>
            <x-pagination :paginator="$releases" label="{{ __('atualizações') }}" />
        @endif
    </x-panel>
@endsection
