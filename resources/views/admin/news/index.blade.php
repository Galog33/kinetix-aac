@extends('layouts.admin')

@section('title', __('Notícias'))

@php
    $newLabel = ['article' => __('Nova notícia'), 'ticker' => __('Nova atualização'), 'hint' => __('Nova dica')][$newType];
    $empty = [
        '' => __('Nenhuma publicação encontrada com esses filtros.'),
        'article' => __('Nenhuma notícia encontrada com esses filtros.'),
        'ticker' => __('Nenhuma atualização rápida encontrada com esses filtros.'),
        'hint' => __('Nenhuma dica do client encontrada com esses filtros.'),
        'compendium' => __('Nada no Compendium com esses filtros. Escolha uma categoria do Compendium ao editar uma notícia.'),
    ][$tab];
@endphp

@section('header')
    <x-admin.page-header title="{{ __('Notícias') }}" :crumbs="[__('Conteúdo') => null]" description="{{ __('Notícias completas, atualizações rápidas, dicas e o Compendium do client.') }}">
        <x-slot:actions>
            <x-button variant="success" size="sm" :href="route('admin.news.create', ['type' => $newType])" icon="plus">{{ $newLabel }}</x-button>
        </x-slot:actions>
        <x-slot:tabs><x-admin.tabs :tabs="$tabs" :current="$tab" label="{{ __('Tipos de publicação') }}" /></x-slot:tabs>
    </x-admin.page-header>
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.news', array_filter(['type' => $tab, 'search' => $search]))" :active="$status === ''" :count="$counts['']">{{ __('Todas') }}</x-admin.chip>
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.news', array_filter(['type' => $tab, 'status' => $key, 'search' => $search]))" :active="$status === $key" :count="$counts[$key]">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <x-search-bar :action="route('admin.news')" :value="$search" placeholder="{{ __('Título ou resumo') }}" :keep="['type' => $tab, 'status' => $status]" />
        </x-slot:actions>

        @if ($news->isEmpty())
            <x-admin.empty icon="newspaper">{{ $empty }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>{{ __('Publicação') }}</th>
                        <th>{{ __('Tipo') }}</th>
                        <th>{{ __('Situação') }}</th>
                        <th>{{ __('Data') }}</th>
                        <th class="text-right"><span class="sr-only">{{ __('Ações') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($news as $item)
                        <tr data-href="{{ route('admin.news.edit', $item) }}" class="cursor-pointer">
                            <td class="max-w-lg whitespace-normal">
                                <a href="{{ route('admin.news.edit', $item) }}" class="rt-link font-semibold">{{ $item->title }}</a>
                                <span class="block truncate text-[11px] text-muted">{{ $item->excerpt() ?: '—' }}</span>
                            </td>
                            <td>
                                <div class="flex flex-wrap items-center gap-1">
                                    <x-badge :variant="$item->typeVariant()" soft :icon="$item->typeIcon()">{{ $item->typeLabel() }}</x-badge>
                                    @if ($item->compendium)<x-badge variant="neutral" soft icon="book-open" title="Compendium: {{ $item->compendiumLabel() }}">Compendium</x-badge>@endif
                                </div>
                                @if ($item->type !== 'hint')<span class="mt-0.5 block text-[10px] text-muted">{{ $item->categoryLabel() }}</span>@endif
                            </td>
                            <td>
                                @if ($item->status() === 'published' && $item->isExpired())
                                    <x-badge variant="neutral" soft>{{ __('Expirada') }}</x-badge>
                                @else
                                    <x-badge :variant="$item->statusVariant()" soft>{{ $item->statusLabel() }}</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-[11px]">
                                @if ($item->published_at)
                                    <span class="block"><x-date :value="$item->published_at" /></span>
                                    <span class="block text-muted"><x-date :value="$item->published_at" format="relative" /></span>
                                @else
                                    <span class="text-muted">{{ __('Sem data') }}</span>
                                @endif
                                @if ($item->expires_at)
                                    <span class="block text-muted">{{ __('Até') }} <x-date :value="$item->expires_at" format="date" /></span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1">
                                    @if ($item->type === 'article')
                                        @if ($item->status() === 'published')
                                            <x-button variant="secondary" size="sm" :href="url($item->url())" icon="external-link" target="_blank" :aria-label="__('Ver :title no site', ['title' => $item->title])" :title="__('Ver no site')" />
                                        @else
                                            <x-button variant="secondary" size="sm" :href="route('admin.news.preview', $item)" icon="eye" target="_blank" :aria-label="__('Pré-visualizar :title', ['title' => $item->title])" title="{{ __('Pré-visualizar') }}" />
                                        @endif
                                    @endif
                                    <x-button size="sm" :href="route('admin.news.edit', $item)" icon="pencil" :aria-label="__('Editar :title', ['title' => $item->title])" title="{{ __('Editar') }}" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($news->hasPages())
            <x-slot:footer><x-pagination :paginator="$news" label="{{ __('publicações') }}" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
