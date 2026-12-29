@extends('layouts.admin')

@section('title', $news->exists ? 'Edit Post' : 'New publication')

@php
    $local = fn ($date) => $date?->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i');
@endphp

@section('header')
    <x-admin.page-header :title="$news->exists ? $news->title : 'New publication'" :crumbs="['Content' => null, 'News' => route('admin.news')]">
        @if ($news->exists)
            <x-slot:badges><x-badge :variant="$news->statusVariant()" soft>{{ $news->statusLabel() }}</x-badge></x-slot:badges>
        @endif
        <x-slot:actions>
            @if ($news->exists && $news->type === 'article')
                <x-button variant="secondary" size="sm" :href="route('admin.news.preview', $news)" icon="eye" target="_blank">Preview</x-button>
                @if ($news->status() === 'published')
                    <x-button variant="secondary" size="sm" :href="url($news->url())" icon="external-link" target="_blank">Ver no site</x-button>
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

        <x-admin.card title="Type of publication" icon="layers">
            <fieldset>
                <legend class="sr-only">Type of publication</legend>
                <div class="grid gap-2 md:grid-cols-3">
                    <x-form.choice name="type" value="article" icon="newspaper" title="News" :checked="$type === 'article'"
                        description="Site's own page, with full text, image and link to share." />
                    <x-form.choice name="type" value="ticker" icon="zap" title="Quick update" :checked="$type === 'ticker'"
                        description="A short line in the Last Updates list of the home page." />
                    <x-form.choice name="type" value="hint" icon="lightbulb" title="Client Tip" :checked="$type === 'hint'"
                        description="Appears on the OTClient login screen, with optional image." />
                </div>
                <x-form.error name="type" />
            </fieldset>
        </x-admin.card>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
            <x-admin.card title="Content" icon="pen-line">
                <div class="space-y-3">
                    <x-field name="title" label="Title" :value="$news->title" maxlength="150" mark="required" required />

                    <div data-show-if="type=article">
                        <x-textarea name="body" label="News Text" :value="$news->body" rows="18" class="font-mono text-[11px]" mark="required">
                            <x-slot:hint>Simple text (leave a blank line between paragraphs) or HTML, which appears on the site the way it was written. Images with address starting in /images also work in Compendium.</x-slot:hint>
                        </x-textarea>
                    </div>

                    <div data-show-if="type=article">
                        <x-textarea name="summary" id="summary-article" label="Resumo" :value="$news->summary" rows="3" maxlength="2000" mark="optional"
                            hint="A phrase or two about the news. Used when it appears on lists." />
                    </div>
                    <div data-show-if="type=ticker">
                        <x-textarea name="summary" id="summary-ticker" label="Update text" :value="$news->summary" rows="4" maxlength="2000" mark="required"
                            hint="Appears after the title in the Last Updates list. Accepts simple HTML (black, links)." />
                    </div>
                    <div data-show-if="type=hint">
                        <x-textarea name="summary" id="summary-hint" label="Tip Text" :value="$news->summary" rows="4" maxlength="2000" mark="required"
                            hint="A short hint: the client shows the title and this text side by side with the image." />
                    </div>
                    <div data-show-if="type=hint">
                        <x-field name="image" label="Image" :value="$news->image" maxlength="255" mark="optional" placeholder="/images/hints/montaria.png"
                            hint="Caminho de uma imagem do site (começando em /) ou endereço completo (https://...)." />
                    </div>
                </div>
            </x-admin.card>

            <div class="space-y-4">
                <x-admin.card title="Publication" icon="calendar-clock">
                    <div class="space-y-3">
                        <x-form-select name="status" label="Situation" :options="['draft' => 'Draft (doesn\'t appear anywhere)', 'published' => 'Published']" :selected="$news->published_at ? 'published' : 'draft'" />
                        <x-field name="published_at" type="datetime-local" label="Date of publication" :value="$local($news->published_at)"
                            hint="Empty = now. A future date leaves the publication scheduled." />
                        <div data-show-if="type=hint">
                            <x-field name="expires_at" type="datetime-local" label="Show up" :value="$local($news->expires_at)" mark="optional"
                                hint="After this date the tip leaves the client alone. Empty = no deadline." />
                        </div>
                    </div>
                </x-admin.card>

                <div data-show-if="type=article,ticker">
                    <x-admin.card title="No site" icon="globe">
                        <div class="space-y-3">
                            <x-form-select name="category" label="Category" :options="$categories" :selected="$news->category" hint="Set the icon next to the title." />
                            <div data-show-if="type=article">
                                <x-field name="slug" label="Address" :value="$news->slug" maxlength="160" mark="optional"
                                    hint="Final part of the link (/news/address). Empty = generated from the title." />
                            </div>
                        </div>
                    </x-admin.card>
                </div>

                <x-admin.card title="Compendium do client" icon="book-open">
                    <div class="space-y-3">
                        <p class="text-[11px] text-muted">News window and guides inside the OTClient. Only what is published and with a chosen category appears there.</p>
                        <x-form-select name="compendium" label="Category in Compendium" :options="$compendiumCategories" :selected="$news->compendium"
                            placeholder="Not shown on Compendium" />
                        <x-form-select name="compendium_parent_id" label="Grupo" :options="$compendiumGroups" :selected="$news->compendium_parent_id"
                            placeholder="None (shows loose in the list)" mark="optional"
                            hint="Places this publication within another in Compendium (e.g. chapters of a guide). It starts using the group category." />
                    </div>
                </x-admin.card>
            </div>
        </div>

        <div class="rt-admin-savebar">
            <x-button variant="success" icon="save">{{ $news->exists ? 'Save Changes' : 'Create Post' }}</x-button>
            <x-button variant="secondary" :href="route('admin.news', ['type' => $news->type])">Cancel</x-button>
            @if ($news->exists)
                <span class="text-[11px] text-on-dark/60">Last amended <x-date :value="$news->updated_at" format="relative" /></span>
                <x-button variant="danger" size="sm" icon="trash-2" form="delete-news" class="ml-auto">Delete</x-button>
            @endif
        </div>
    </form>

    @if ($news->exists)
        <form id="delete-news" method="POST" action="{{ route('admin.news.destroy', $news) }}" data-confirm="Excluir &quot;{{ $news->title }}&quot;? Não dá para desfazer.">
            @csrf
            @method('DELETE')
        </form>
    @endif
@endsection
