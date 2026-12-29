@extends('layouts.admin')

@section('title', $news->exists ? __('Editar publicação') : __('Nova publicação'))

@php
    $local = fn ($date) => $date?->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i');
@endphp

@section('header')
    <x-admin.page-header :title="$news->exists ? $news->title : __('Nova publicação')" :crumbs="[__('Conteúdo') => null, __('Notícias') => route('admin.news')]">
        @if ($news->exists)
            <x-slot:badges><x-badge :variant="$news->statusVariant()" soft>{{ $news->statusLabel() }}</x-badge></x-slot:badges>
        @endif
        <x-slot:actions>
            @if ($news->exists && $news->type === 'article')
                <x-button variant="secondary" size="sm" :href="route('admin.news.preview', $news)" icon="eye" target="_blank">{{ __('Pré-visualizar') }}</x-button>
                @if ($news->status() === 'published')
                    <x-button variant="secondary" size="sm" :href="url($news->url())" icon="external-link" target="_blank">{{ __('Ver no site') }}</x-button>
                @endif
            @endif
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    @php
        $type = old('type', $news->type);
    @endphp
    <form method="POST" action="{{ $news->exists ? route('admin.news.update', $news) : route('admin.news.store') }}" class="space-y-4">
        @csrf
        @if ($news->exists) @method('PUT') @endif

        <x-admin.card title="{{ __('Tipo de publicação') }}" icon="layers">
            <fieldset>
                <legend class="sr-only">{{ __('Tipo de publicação') }}</legend>
                <div class="grid gap-2 md:grid-cols-3">
                    <x-form.choice name="type" value="article" icon="newspaper" title="{{ __('Notícia') }}" :checked="$type === 'article'"
                        description="{{ __('Página própria no site, com texto completo, imagem e link para compartilhar.') }}" />
                    <x-form.choice name="type" value="ticker" icon="zap" title="{{ __('Atualização rápida') }}" :checked="$type === 'ticker'"
                        description="{{ __('Uma linha curta na lista de Últimas Atualizações da página inicial.') }}" />
                    <x-form.choice name="type" value="hint" icon="lightbulb" title="{{ __('Dica do client') }}" :checked="$type === 'hint'"
                        description="{{ __('Aparece na tela de login do OTClient, com imagem opcional.') }}" />
                </div>
                <x-form.error name="type" />
            </fieldset>
        </x-admin.card>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
            <x-admin.card title="{{ __('Conteúdo') }}" icon="pen-line">
                <div class="space-y-3">
                    <x-field name="title" label="{{ __('Título') }}" :value="$news->title" maxlength="150" mark="required" required />

                    <div data-show-if="type=article">
                        <x-textarea name="body" label="{{ __('Texto da notícia') }}" :value="$news->body" rows="18" class="font-mono text-[11px]" mark="required">
                            <x-slot:hint>{{ __('Texto simples (deixe uma linha em branco entre os parágrafos) ou HTML, que aparece no site do jeito que foi escrito. Imagens com endereço começando em /images também funcionam no Compendium.') }}</x-slot:hint>
                        </x-textarea>
                    </div>

                    <div data-show-if="type=article">
                        <x-textarea name="summary" id="summary-article" :label="__('Resumo')" :value="$news->summary" rows="3" maxlength="2000" mark="optional"
                            hint="{{ __('Uma ou duas frases sobre a notícia. Usado quando ela aparece em listas.') }}" />
                    </div>
                    <div data-show-if="type=ticker">
                        <x-textarea name="summary" id="summary-ticker" label="{{ __('Texto da atualização') }}" :value="$news->summary" rows="4" maxlength="2000" mark="required"
                            hint="{{ __('Aparece depois do título na lista de Últimas Atualizações. Aceita HTML simples (negrito, links).') }}" />
                    </div>
                    <div data-show-if="type=hint">
                        <x-textarea name="summary" id="summary-hint" label="{{ __('Texto da dica') }}" :value="$news->summary" rows="4" maxlength="2000" mark="required"
                            hint="{{ __('Uma dica curta: o client mostra o título e este texto lado a lado com a imagem.') }}" />
                    </div>
                    <div data-show-if="type=hint">
                        <x-field name="image" label="{{ __('Imagem') }}" :value="$news->image" maxlength="255" mark="optional" placeholder="/images/hints/montaria.png"
                            :hint="__('Caminho de uma imagem do site (começando em /) ou endereço completo (https://...).')" />
                    </div>
                </div>
            </x-admin.card>

            <div class="space-y-4">
                <x-admin.card title="{{ __('Publicação') }}" icon="calendar-clock">
                    <div class="space-y-3">
                        <x-form-select name="status" label="{{ __('Situação') }}" :options="['draft' => __('Rascunho (não aparece em lugar nenhum)'), 'published' => __('Publicada')]" :selected="$news->published_at ? 'published' : 'draft'" />
                        <x-field name="published_at" type="datetime-local" label="{{ __('Data de publicação') }}" :value="$local($news->published_at)"
                            hint="{{ __('Vazia = agora. Uma data futura deixa a publicação agendada.') }}" />
                        <div data-show-if="type=hint">
                            <x-field name="expires_at" type="datetime-local" label="{{ __('Mostrar até') }}" :value="$local($news->expires_at)" mark="optional"
                                hint="{{ __('Depois desta data a dica sai do client sozinha. Vazio = sem prazo.') }}" />
                        </div>
                    </div>
                </x-admin.card>

                <div data-show-if="type=article,ticker">
                    <x-admin.card :title="__('No site')" icon="globe">
                        <div class="space-y-3">
                            <x-form-select name="category" label="{{ __('Categoria') }}" :options="$categories" :selected="$news->category" hint="{{ __('Define o ícone ao lado do título.') }}" />
                            <div data-show-if="type=article">
                                <x-field name="slug" label="{{ __('Endereço') }}" :value="$news->slug" maxlength="160" mark="optional"
                                    hint="{{ __('Parte final do link (/news/endereco). Vazio = gerado a partir do título.') }}" />
                            </div>
                        </div>
                    </x-admin.card>
                </div>

                <x-admin.card :title="__('Compendium do client')" icon="book-open">
                    <div class="space-y-3">
                        <p class="text-[11px] text-muted">{{ __('Janela de notícias e guias dentro do OTClient. Só aparece lá o que estiver publicado e com uma categoria escolhida.') }}</p>
                        <x-form-select name="compendium" label="{{ __('Categoria no Compendium') }}" :options="$compendiumCategories" :selected="$news->compendium"
                            placeholder="{{ __('Não aparece no Compendium') }}" />
                        <x-form-select name="compendium_parent_id" :label="__('Grupo')" :options="$compendiumGroups" :selected="$news->compendium_parent_id"
                            placeholder="{{ __('Nenhum (aparece solta na lista)') }}" mark="optional"
                            hint="{{ __('Coloca esta publicação dentro de outra no Compendium (ex.: capítulos de um guia). Ela passa a usar a categoria do grupo.') }}" />
                    </div>
                </x-admin.card>
            </div>
        </div>

        <div class="rt-admin-savebar">
            <x-button variant="success" icon="save">{{ $news->exists ? __('Salvar alterações') : __('Criar publicação') }}</x-button>
            <x-button variant="secondary" :href="route('admin.news', ['type' => $news->type])">{{ __('Cancelar') }}</x-button>
            @if ($news->exists)
                <span class="text-[11px] text-on-dark/60">{{ __('Última alteração') }} <x-date :value="$news->updated_at" format="relative" /></span>
                <x-button variant="danger" size="sm" icon="trash-2" form="delete-news" class="ml-auto">{{ __('Excluir') }}</x-button>
            @endif
        </div>
    </form>

    @if ($news->exists)
        <form id="delete-news" method="POST" action="{{ route('admin.news.destroy', $news) }}" data-confirm="{{ __('Excluir ":title"? Não dá para desfazer.', ['title' => $news->title]) }}">
            @csrf
            @method('DELETE')
        </form>
    @endif
@endsection
