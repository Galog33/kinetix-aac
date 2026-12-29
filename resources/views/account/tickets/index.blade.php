@extends('layouts.app')

@section('title', 'My Tickets')

@section('content')
    @if ($knownIssues->isNotEmpty())
        <x-panel title="Problemas Conhecidos" icon="triangle-alert">
            <x-support.known-issues :issues="$knownIssues" />
        </x-panel>
    @endif

    <x-panel title="Support Tickets" icon="ticket">
        <x-status />
        <x-card as="form" method="GET" action="{{ route('support') }}" class="mb-3 grid grid-cols-2 sm:grid-cols-[1fr_1fr_1fr_1fr_auto] gap-2 items-end">
            <div>
                <label for="f-cat" class="block text-[10px] text-muted mb-0.5">Category</label>
                <x-select id="f-cat" name="category"><option value="">All Categories</option>@foreach (\App\Models\Ticket::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected($category === $k)>{{ $l }}</option>@endforeach</x-select>
            </div>
            <div>
                <label for="f-status" class="block text-[10px] text-muted mb-0.5">Status</label>
                <x-select id="f-status" name="status"><option value="">All Status</option>@foreach (\App\Models\Ticket::STATUSES as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach</x-select>
            </div>
            <div>
                <label for="f-sort" class="block text-[10px] text-muted mb-0.5">Sort By</label>
                <x-select id="f-sort" name="sort">@foreach ($sorts as $k => $l)<option value="{{ $k }}" @selected($sort === $k)>{{ $l }}</option>@endforeach</x-select>
            </div>
            <div>
                <label for="f-dir" class="block text-[10px] text-muted mb-0.5">Direction</label>
                <x-select id="f-dir" name="dir"><option value="desc">Decrescente</option><option value="asc" @selected($dir === 'asc')>Crescente</option></x-select>
            </div>
            <x-button size="sm" class="h-[30px] col-span-2 sm:col-span-1">Apply Filters</x-button>
        </x-card>

        <x-card class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <p class="text-[11px]">Need help? Create a support ticket and our staff will help you as soon as possible.</p>
            <x-button size="sm" :href="route('account.tickets.create')"><span class="text-sm leading-none">+</span>New Ticket</x-button>
        </x-card>
        <p class="mb-2 text-right text-[11px] text-muted">Results: {{ $tickets->total() }}</p>

        @if ($tickets->isEmpty())
            <x-empty icon="ticket">
                No tickets found.
                @if (! $status && ! $category && $tickets->total() === 0)
                    <x-slot:action><x-button size="sm" icon="plus" :href="route('account.tickets.create')">Create Your First Ticket</x-button></x-slot:action>
                @endif
            </x-empty>
        @else
            <x-table scroll>
                    <thead><tr><th class="w-14">#</th><th>Subject</th><th>Category</th><th>Updated</th><th class="text-right">Situation</th></tr></thead>
                    <tbody>
                        @foreach ($tickets as $ticket)
                            <tr class="cursor-pointer" data-href="{{ route('account.tickets.show', $ticket) }}">
                                <td class="text-muted">#{{ $ticket->id }}</td>
                                <td><a href="{{ route('account.tickets.show', $ticket) }}" class="rt-link font-semibold">{{ $ticket->subject }}</a></td>
                                <td>{{ $ticket->categoryLabel() }}</td>
                                <td class="whitespace-nowrap text-[11px]"><x-date :value="$ticket->last_reply_at ?? $ticket->created_at" format="long-time" /></td>
                                <td class="text-right"><x-ticket.status :ticket="$ticket" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            <x-pagination :paginator="$tickets" label="tickets" />
        @endif
    </x-panel>
@endsection
