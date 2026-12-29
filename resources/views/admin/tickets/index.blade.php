@extends('layouts.admin')

@section('title', 'Tickets')

@section('header')
    <x-admin.page-header title="Tickets" :crumbs="['Suporte' => null]" description="Calls for help from the players. In line, first the out-of-time ones, then the highest priority and who has waited longer." />
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
        <x-admin.kpi label="Waiting staff." icon="inbox" :href="route('admin.tickets')" hint="In line now">{{ $stats['waiting'] }}</x-admin.kpi>
        <x-admin.kpi label="Out of date" icon="alarm-clock" :href="route('admin.tickets', ['late' => 1])" hint="Time limit of priority burst" :alert="$stats['late'] > 0">{{ $stats['late'] }}</x-admin.kpi>
        <x-admin.kpi label="Answered today" icon="message-square-reply" hint="Tickets with Staff Response">{{ $stats['answeredToday'] }}</x-admin.kpi>
        <x-admin.kpi label="1st response" icon="timer" hint="Average of the last 30 days">{{ $stats['firstResponse'] ?? '—' }}</x-admin.kpi>
        <x-admin.kpi label="Satisfaction" icon="star" :hint="$stats['ratings'] ? $stats['ratings'].' '.($stats['ratings'] === 1 ? 'evaluation' : 'evaluations').' in 30 days' : 'No reviews in 30 days'">{{ $stats['rating'] !== null ? App\Support\DisplayNumber::format($stats['rating'], 1).' / 5' : '—' }}</x-admin.kpi>
    </div>

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.tickets', array_filter(['status' => $key, 'category' => $category, 'search' => $search]))" :active="$status === $key && ! $late" :count="$counts[$key] ?? 0" :alert="$key === 'open'">{{ $label }}</x-admin.chip>
                    @if ($key === 'open')
                        <x-admin.chip :href="route('admin.tickets', array_filter(['late' => 1, 'category' => $category, 'search' => $search]))" :active="$late" :count="$lateCount" alert>Out of date</x-admin.chip>
                    @endif
                @endforeach
                <x-admin.chip :href="route('admin.tickets', array_filter(['status' => 'all', 'category' => $category, 'search' => $search]))" :active="$status === '' && $owner === ''" :count="$counts->sum()">All</x-admin.chip>
                <span class="mx-1 w-px self-stretch bg-line" aria-hidden="true"></span>
                <x-admin.chip :href="route('admin.tickets', array_filter(['status' => 'all', 'owner' => 'mine']))" :active="$owner === 'mine'" :count="$mineCount">Comigo</x-admin.chip>
                <x-admin.chip :href="route('admin.tickets', array_filter(['owner' => 'none', 'category' => $category, 'search' => $search]))" :active="$owner === 'none'">Unaccountable</x-admin.chip>
            </div>
            <x-search-bar :action="route('admin.tickets')" :value="$search" placeholder="Number, title, account or character" :keep="['status' => $status === '' ? 'all' : $status, 'late' => $late, 'owner' => $owner]" :active="(string) $category !== ''">
                <x-select name="category" :options="$categories" :selected="$category" placeholder="All categories" aria-label="Category" class="w-44" />
            </x-search-bar>
        </x-slot:actions>

        @if ($tickets->isEmpty())
            <x-admin.empty icon="life-buoy">{{ $status === 'open' && $search === '' && $category === '' && $owner === '' ? ($late ? 'No tickets out of date.' : 'No ticket waiting for an answer.') : 'No tickets found.' }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Subject</th>
                        <th>Account</th>
                        <th>Situation</th>
                        <th>Time limit</th>
                        <th>Responsible</th>
                        <th>Last Message</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tickets as $ticket)
                        @php($waitingLong = $ticket->isOverdue())
                        <tr data-href="{{ route('admin.tickets.show', $ticket) }}" @class(['cursor-pointer', 'rt-admin-row-alert' => $waitingLong])>
                            <td class="text-muted">{{ $ticket->id }}</td>
                            <td class="max-w-md">
                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="rt-link font-semibold">{{ $ticket->subject }}</a>
                                <span class="block text-[10px] text-muted">{{ $ticket->categoryLabel() }}@if ($ticket->character_name) · {{ $ticket->character_name }}@endif @if ($ticket->reported_name) · report about {{ $ticket->reported_name }} @endif · {{ $ticket->public_messages_count }} {{ $ticket->public_messages_count === 1 ? 'message' : 'messages' }}</span>
                                @if ($ticket->latestMessage)
                                    <span class="mt-0.5 block max-w-md truncate text-[11px] text-muted">
                                        <x-icon :name="$ticket->latestMessage->from_staff ? 'shield-check' : 'corner-down-right'" class="inline h-3 w-3" />
                                        {{ Str::limit($ticket->latestMessage->body, 110) }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                {{ $accounts[$ticket->account_id] ?? ($ticket->account_id ? '#'.$ticket->account_id : '—') }}
                                @if ($ticket->isGuest())<x-badge variant="purple" soft icon="key-round" class="ml-1">Sem login</x-badge>@endif
                            </td>
                            <td><x-ticket.status :ticket="$ticket" /></td>
                            <td class="whitespace-nowrap"><x-ticket.deadline :ticket="$ticket" /></td>
                            <td class="whitespace-nowrap">
                                @if ($ticket->assigned_to === $me)
                                    <x-badge variant="info" soft icon="user-check">You</x-badge>
                                @elseif ($ticket->assigned_to)
                                    {{ $accounts[$ticket->assigned_to] ?? '#'.$ticket->assigned_to }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td @class(['whitespace-nowrap', 'font-semibold text-danger' => $waitingLong]) title="{{ $ticket->last_reply_at?->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}">
                                <x-date :value="$ticket->last_reply_at" format="relative" empty="—" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($tickets->hasPages())
            <x-slot:footer><x-pagination :paginator="$tickets" label="tickets" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
