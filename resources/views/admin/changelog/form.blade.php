@extends('layouts.admin')

@section('title', $changelog->exists ? 'Edit Version' : 'New version')

@section('header')
    <x-admin.page-header :title="$changelog->exists ? $changelog->typeLabel().' '.$changelog->version : 'New version'" :crumbs="['Content' => null, 'Changelog' => route('admin.changelog')]">
        @if ($changelog->exists)
            <x-slot:badges><x-badge :variant="$changelog->statusVariant()" soft>{{ $changelog->statusLabel() }}</x-badge></x-slot:badges>
        @endif
        @if ($changelog->exists && $changelog->status() === 'published')
            <x-slot:actions>
                <x-button variant="secondary" size="sm" :href="route('changelog', ['type' => $changelog->type])" icon="external-link" target="_blank">Ver no site</x-button>
            </x-slot:actions>
        @endif
    </x-admin.page-header>
@endsection

@section('content')
    <form method="POST" action="{{ $changelog->exists ? route('admin.changelog.update', $changelog) : route('admin.changelog.store') }}" class="space-y-4">
        @csrf
        @if ($changelog->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
            <x-admin.card title="Amendments" icon="list">
                <x-textarea name="entries" label="Change List" :value="$changelog->entries" rows="16" maxlength="20000" mark="required" required
                    hint="A change per line, in the order in which they should appear. Empty lines are ignored." />
            </x-admin.card>

            <div class="space-y-4">
                <x-admin.card title="Version" icon="tag">
                    <div class="space-y-3">
                        <x-form-select name="type" label="Category" :options="$types" :selected="$changelog->type"
                            hint="Client: the program the player downloads. Server: what changes in the save server." />
                        <x-field name="version" label="Version" :value="$changelog->version" maxlength="20" placeholder="v14.7" mark="required" required
                            hint="Without the &quot;v&quot;, it is placed alone." />
                    </div>
                </x-admin.card>

                <x-admin.card title="Publication" icon="calendar-clock">
                    <div class="space-y-3">
                        <x-form-select name="status" label="Situation" :options="['draft' => 'Draft (does not appear on the site)', 'published' => 'Published']" :selected="$changelog->published_at ? 'published' : 'draft'" />
                        <x-field name="published_at" type="datetime-local" label="Date of publication" :value="$changelog->published_at?->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i')"
                            hint="Empty = now. A future date leaves the scheduled version." />
                    </div>
                </x-admin.card>
            </div>
        </div>

        <div class="rt-admin-savebar">
            <x-button variant="success" icon="save">{{ $changelog->exists ? 'Save Changes' : 'Create Version' }}</x-button>
            <x-button variant="secondary" :href="route('admin.changelog')">Cancel</x-button>
            @if ($changelog->exists)
                <x-button variant="danger" size="sm" icon="trash-2" form="delete-changelog" class="ml-auto">Delete</x-button>
            @endif
        </div>
    </form>

    @if ($changelog->exists)
        <form id="delete-changelog" method="POST" action="{{ route('admin.changelog.destroy', $changelog) }}" data-confirm="Excluir a versão {{ $changelog->version }}? Não dá para desfazer.">
            @csrf
            @method('DELETE')
        </form>
    @endif
@endsection
