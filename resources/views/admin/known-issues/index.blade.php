@extends('layouts.admin')

@section('title', 'Problemas conhecidos')

@section('header')
    <x-admin.page-header title="Problemas conhecidos" :crumbs="['Suporte' => null]"
        description="Warnings that the player sees on the support before opening the ticket. Connect the tickets about the same problem to it: when resolved, everyone gets the answer." />
@endsection

@section('content')
    <x-admin.card :title="$editing ? 'Edit Problem' : 'Publicar problema'" :icon="$editing ? 'pencil' : 'plus'">
        <form method="POST" action="{{ $editing ? route('admin.known-issues.update', $editing) : route('admin.known-issues.store') }}" class="space-y-3">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[2fr_1fr]">
                <x-field name="title" label="Title" mark="required" minlength="4" maxlength="120" required :value="$editing?->title"
                    placeholder="E.g. PIX Coins taking time to get in." />
                <x-form-select name="category" label="Category" :options="$categories" placeholder="All of them (always appear)" :selected="$editing?->category"
                    hint="With category, the warning appears when the player chooses it." />
            </div>
            <x-textarea name="body" label="What a player needs to know" mark="required" rows="3" minlength="10" maxlength="2000" required
                placeholder="What happens, who gets affected and if you have to do something." :value="$editing?->body" />
            <div class="flex justify-end gap-2">
                @if ($editing)
                    <x-button variant="secondary" size="sm" :href="route('admin.known-issues')">Cancel</x-button>
                @endif
                <x-button size="sm" :icon="$editing ? 'save' : 'megaphone'">{{ $editing ? 'Save' : 'Publicar' }}</x-button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Open" icon="triangle-alert" flush>
        @if ($open->isEmpty())
            <x-admin.empty icon="circle-check">No known problem in the open.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Problema</th><th>Category</th><th>Tickets</th><th>Resolver</th></tr></thead>
                <tbody>
                    @foreach ($open as $issue)
                        <tr>
                            <td class="align-top">
                                <span class="font-semibold">{{ $issue->title }}</span>
                                <span class="block max-w-md whitespace-pre-line text-[11px] text-muted">{{ $issue->body }}</span>
                                <span class="mt-1.5 flex gap-1.5">
                                    <x-button variant="secondary" size="sm" icon="pencil" :href="route('admin.known-issues', ['edit' => $issue->id])">Edit</x-button>
                                    <form method="POST" action="{{ route('admin.known-issues.destroy', $issue) }}" data-confirm="Exclude this problem? The connected tickets are left without it.">
                                        @csrf @method('DELETE')
                                        <x-button variant="danger" size="sm" icon="trash-2">Delete</x-button>
                                    </form>
                                </span>
                            </td>
                            <td class="align-top whitespace-nowrap">{{ $issue->categoryLabel() }}</td>
                            <td class="align-top">{{ $issue->tickets_count }} em andamento</td>
                            <td class="align-top">
                                <form method="POST" action="{{ route('admin.known-issues.resolve', $issue) }}" class="flex flex-wrap items-center gap-1.5"
                                    data-confirm="Marcar como resolvido e responder {{ $issue->tickets_count }} ticket(s)?">
                                    @csrf
                                    <x-input name="message" maxlength="2000" placeholder="Extra message (optional)" aria-label="Extra message" class="w-60" />
                                    <x-button variant="success" size="sm" icon="check">Resolvido</x-button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>

    @if ($resolved->isNotEmpty())
        <x-admin.card title="Resolvidos" icon="circle-check" flush>
            <x-table scroll>
                <thead><tr><th>Problema</th><th>Category</th><th>Tickets</th><th>Resolvido em</th></tr></thead>
                <tbody>
                    @foreach ($resolved as $issue)
                        <tr>
                            <td>{{ $issue->title }}</td>
                            <td>{{ $issue->categoryLabel() }}</td>
                            <td>{{ $issue->tickets_count }}</td>
                            <td class="whitespace-nowrap"><x-date :value="$issue->resolved_at" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <x-slot:footer><p class="text-[11px] text-muted">Problems solved still appear in support by {{ \App\Models\KnownIssue::SHOW_RESOLVED_DAYS }} days, with the "Resolved" stamp.</p></x-slot:footer>
        </x-admin.card>
    @endif
@endsection
