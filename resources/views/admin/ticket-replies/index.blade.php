@extends('layouts.admin')

@section('title', 'Can not open message')

@section('header')
    <x-admin.page-header title="Can not open message" :crumbs="['Suporte' => null]"
        description="Answers saved to use in tickets. In the ticket, one click puts the text in the answer box, and you can edit before sending." />
@endsection

@section('content')
    <x-admin.card :title="$editing ? 'Can not open message' : 'Can not open message'" :icon="$editing ? 'pencil' : 'plus'">
        <form method="POST" action="{{ $editing ? route('admin.ticket-replies.update', $editing) : route('admin.ticket-replies.store') }}" class="space-y-3">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[2fr_1fr]">
                <x-field name="title" label="Button name" mark="required" minlength="2" maxlength="60" required :value="$editing?->title"
                    placeholder="Ex.: Lag: pedir tracert" hint="Only the staff sees it." />
                <x-form-select name="category" label="Category" :options="$categories" placeholder="All" :selected="$editing?->category"
                    hint="In the tickets of this category, the message appears first." />
            </div>
            <x-textarea name="body" id="reply-text" label="Text" mark="required" rows="8" minlength="5" maxlength="4000" required :value="$editing?->body">
                <x-slot:hint>
                    Bookmarks exchanged for ticket data:
                    @foreach ($placeholders as $placeholder => $meaning)
                        <code>{{ $placeholder }}</code> ({{ $meaning }}){{ $loop->last ? '.' : ',' }}
                    @endforeach
                </x-slot:hint>
            </x-textarea>
            <div class="flex justify-end gap-2">
                @if ($editing)
                    <x-button variant="secondary" size="sm" :href="route('admin.ticket-replies')">Cancel</x-button>
                @endif
                <x-button size="sm" icon="save">{{ $editing ? 'Save' : 'Can not open message' }}</x-button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Messages" icon="message-square-text" flush>
        @if ($replies->isEmpty())
            <x-admin.empty icon="message-square-text">No message ready.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Message</th><th>Category</th><th>Usos</th><th>Last Use</th><th>Actions</th></tr></thead>
                <tbody>
                    @foreach ($replies as $reply)
                        <tr>
                            <td class="min-w-60 align-top">
                                <span class="font-semibold">{{ $reply->title }}</span>
                                <span class="block max-w-md whitespace-pre-line text-[11px] text-muted">{{ $reply->body }}</span>
                            </td>
                            <td class="align-top whitespace-nowrap">{{ $reply->categoryLabel() }}</td>
                            <td class="align-top"><x-number :value="$reply->uses" /></td>
                            <td class="align-top whitespace-nowrap"><x-date :value="$reply->last_used_at" empty="Nunca" /></td>
                            <td class="align-top">
                                <div class="flex gap-1.5">
                                    <x-button variant="secondary" size="sm" icon="pencil" :href="route('admin.ticket-replies', ['edit' => $reply->id])">Edit</x-button>
                                    <form method="POST" action="{{ route('admin.ticket-replies.destroy', $reply) }}" data-confirm="Excluir a mensagem &quot;{{ $reply->title }}&quot;? As respostas já enviadas não mudam.">
                                        @csrf @method('DELETE')
                                        <x-button variant="danger" size="sm" icon="trash-2">Delete</x-button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>
@endsection
