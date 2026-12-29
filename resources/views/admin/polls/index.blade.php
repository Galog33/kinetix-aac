@extends('layouts.admin')

@section('title', 'Polls')

@section('header')
    <x-admin.page-header title="Polls" :crumbs="['Content' => null]" description="Votes open to players on the site.">
        <x-slot:actions>
            <x-button variant="success" size="sm" :href="route('admin.polls.create')" icon="plus">New poll</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.polls', array_filter(['search' => $search]))" :active="$status === ''" :count="$counts['']">All</x-admin.chip>
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.polls', array_filter(['status' => $key, 'search' => $search]))" :active="$status === $key" :count="$counts[$key] ?? 0">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <x-search-bar :action="route('admin.polls')" :value="$search" placeholder="Search for the title" :keep="['status' => $status]" />
        </x-slot:actions>

        @if ($polls->isEmpty())
            <x-admin.empty icon="vote">
                @if ($counts[''] === 0)
                    No polls created yet. Polls appear in /polls and each account votes once.
                    <span class="mt-2 block"><x-button variant="success" size="sm" :href="route('admin.polls.create')" icon="plus">Create the first poll</x-button></span>
                @else
                    No polls found with those filters.
                @endif
            </x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>Poll</th>
                        <th>Situation</th>
                        <th>Period</th>
                        <th>Result</th>
                        <th class="text-right"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($polls as $poll)
                        @php($leader = $leaders[$poll->id] ?? null)
                        <tr data-href="{{ route('admin.polls.show', $poll) }}" class="cursor-pointer">
                            <td class="max-w-md whitespace-normal">
                                <a href="{{ route('admin.polls.show', $poll) }}" class="rt-link font-semibold">{{ $poll->title }}</a>
                                @if ($poll->featured)<x-badge variant="gold" soft icon="star">Destaque</x-badge>@endif
                                @if ($poll->reward_coins > 0)<x-badge variant="gold" soft icon="gift">{{ $poll->reward_coins }} coins</x-badge>@endif
                                <span class="block text-[11px] text-muted">
                                    {{ $poll->typeLabel() }} · {{ $poll->options->count() }} options · {{ $poll->rules() ? implode(', ', $poll->rules()) : 'any account votes' }}
                                </span>
                            </td>
                            <td>
                                <x-badge :variant="$poll->statusVariant()" soft>{{ $poll->statusLabel() }}</x-badge>
                                <span class="mt-0.5 block text-[11px] text-muted">{{ $poll->timeLabel() }}</span>
                            </td>
                            <td class="whitespace-nowrap text-[11px]">
                                <span class="block"><x-date :value="$poll->starts_at" /></span>
                                <span class="block text-muted">until <x-date :value="$poll->ends_at" /></span>
                                @if ($poll->status() === 'open')
                                    <x-progress :value="$poll->progress()" :label="$poll->progress().'% of period'" class="mt-1 w-28" />
                                @endif
                            </td>
                            <td class="max-w-xs whitespace-normal text-[11px]">
                                <span class="block font-semibold"><x-number :value="$poll->voters_count" /> {{ $poll->voters_count === 1 ? 'voto' : 'votos' }}</span>
                                @if ($leader)
                                    <span class="block text-muted">{{ $poll->type === 'ranked' ? 'Another 1st Choices' : ($poll->status() === 'closed' ? 'Venceu' : 'On the front') }}: <span class="text-ink">{{ $leader['text'] }}</span> (<x-number :value="$leader['pct']" :decimals="1" />%)</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1">
                                    @if ($poll->status() !== 'scheduled')
                                        <x-button variant="secondary" size="sm" :href="route('polls.show', $poll)" icon="external-link" target="_blank" aria-label="Ver {{ $poll->title }} no site" title="Ver no site" />
                                    @endif
                                    <x-button variant="secondary" size="sm" :href="route('admin.polls.edit', $poll)" icon="pencil" aria-label="Editar {{ $poll->title }}" title="Edit" />
                                    <x-button size="sm" :href="route('admin.polls.show', $poll)" icon="chart-bar" aria-label="Resultado de {{ $poll->title }}" title="Result" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($polls->hasPages())
            <x-slot:footer><x-pagination :paginator="$polls" label="polls" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
