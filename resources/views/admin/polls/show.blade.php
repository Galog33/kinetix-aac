@extends('layouts.admin')

@section('title', 'Poll')

@php
    $total = $voters;
@endphp

@section('header')
    <x-admin.page-header :title="$poll->title" :crumbs="['Content' => null, 'Enquetes' => route('admin.polls')]">
        <x-slot:badges><x-badge :variant="$poll->statusVariant()" soft>{{ $poll->statusLabel() }}</x-badge></x-slot:badges>
        <x-slot:actions>
            @if ($poll->status() !== 'scheduled')
                <x-button variant="secondary" size="sm" :href="route('polls.show', $poll)" icon="eye" target="_blank">Ver no site</x-button>
            @endif
            @if ($poll->status() === 'open')
                <form method="POST" action="{{ route('admin.polls.close', $poll) }}" data-confirm="No one else will be able to vote and the result will be made public.">
                    @csrf
                    <x-button variant="secondary" size="sm" icon="lock">Close it now</x-button>
                </form>
            @endif
            <x-button variant="secondary" size="sm" :href="route('admin.polls.create', ['from' => $poll->id])" icon="copy">Duplicar</x-button>
            <x-button size="sm" :href="route('admin.polls.edit', $poll)" icon="pencil">Edit</x-button>
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="vote"><strong><x-number :value="$total" /></strong> votes</x-admin.meta>
            <x-admin.meta icon="list"><strong>{{ $poll->options->count() }}</strong> options</x-admin.meta>
            <x-admin.meta icon="list-checks">{{ $poll->typeLabel() }}@if ($poll->type === 'multiple' && $poll->max_choices) (até {{ $poll->max_choices }})@endif</x-admin.meta>
            <x-admin.meta icon="shield">{{ $poll->rules() ? ucfirst(implode(', ', $poll->rules())) : 'Any account votes' }}</x-admin.meta>
            @if ($poll->featured)<x-admin.meta icon="star">Em destaque no site e no client</x-admin.meta>@endif
            @if ($poll->rewardLabel())<x-admin.meta icon="gift">{{ ucfirst($poll->rewardLabel()) }} · <x-number :value="$rewardsPaid" /> Coins paid so far</x-admin.meta>@endif
            <x-admin.meta icon="eye">Result: {{ mb_strtolower($poll::RESULTS[$poll->results_visibility] ?? '') }}{{ $poll->allow_vote_change ? ' · you can change the vote' : '' }}</x-admin.meta>
            <x-admin.meta icon="calendar"><x-date :value="$poll->starts_at" /> until <x-date :value="$poll->ends_at" /></x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    @php
        $maxDay = max(1, collect($daily)->max('votes') ?? 0);
    @endphp
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="Result" icon="chart-bar">
            @if ($poll->description)<p class="mb-3 whitespace-pre-line text-xs">{{ $poll->description }}</p>@endif

            @if ($poll->options->isEmpty())
                <p class="text-xs text-muted">This poll has no options.</p>
            @elseif ($total === 0)
                <x-admin.empty icon="vote">{{ $poll->status() === 'scheduled' ? 'The vote hasn\'t started yet.' : 'No one has voted yet.' }}</x-admin.empty>
                <ol class="list-decimal space-y-0.5 pl-5 text-xs">
                    @foreach ($poll->options as $option)<li>{{ $option->text }}</li>@endforeach
                </ol>
            @elseif ($poll->type === 'ranked')
                <x-poll.ranked :options="$poll->options" :result="$ranked" :open="$poll->isOpen()" />
            @else
                <x-poll.results :options="$poll->options" :counts="$counts" :total="$voters" :correct="$poll->correctOption()?->id" />
                @if ($poll->type === 'quiz' && $poll->correctOption())
                    <p class="mt-2 text-[11px] text-muted"><strong class="text-success"><x-number :value="$voters ? ($counts[$poll->correctOption()->id] ?? 0) / $voters * 100 : 0" :decimals="1" />%</strong> acertaram.</p>
                @endif
                @if ($poll->type === 'multiple')<p class="mt-2 text-[11px] text-muted"><x-number :value="$counts->sum()" /> choices of <x-number :value="$voters" /> contas; as porcentagens são sobre as contas.</p>@endif
            @endif
            @if ($poll->status() === 'open' && $poll->results_visibility !== 'always')
                <p class="mt-3 text-[11px] text-muted">On the site, the result only appears {{ $poll->results_visibility === 'after_close' ? 'when the poll is over' : 'for those who have voted or after the poll has finished' }}.</p>
            @endif
        </x-admin.card>

        <x-admin.card title="Andamento" icon="activity">
            <div class="space-y-4">
                <div>
                    <div class="flex items-baseline justify-between gap-2 text-xs">
                        <span class="font-semibold">{{ $poll->timeLabel() }}</span>
                        <span class="text-muted">{{ $poll->progress() }}%</span>
                    </div>
                    <x-progress :value="$poll->progress()" :label="$poll->progress().'% of period'" class="mt-1" />
                    <p class="mt-1 flex justify-between text-[10px] text-muted">
                        <span><x-date :value="$poll->starts_at" format="d/m H:i" /></span>
                        <span><x-date :value="$poll->ends_at" format="d/m H:i" /></span>
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <x-stat label="Votes"><x-number :value="$total" /></x-stat>
                    <x-stat label="Last 24 h"><x-number :value="$lastDay" /></x-stat>
                </div>

                @if ($daily)
                    <div>
                        <p class="mb-1 text-[11px] font-semibold text-muted">Votes per day</p>
                        <div class="rt-admin-daybars" role="img" aria-label="Votos por dia, de {{ $daily[0]['date']->format('d/m') }} a {{ end($daily)['date']->format('d/m') }}">
                            @foreach ($daily as $day)
                                <span title="{{ $day['date']->format('d/m') }}: {{ $day['votes'] }} {{ $day['votes'] === 1 ? 'voto' : 'votos' }}" style="height: {{ max(4, round($day['votes'] / $maxDay * 100)) }}%" @class(['is-empty' => $day['votes'] === 0])></span>
                            @endforeach
                        </div>
                        <p class="mt-1 flex justify-between text-[10px] text-muted">
                            <span><x-date :value="$daily[0]['date']" format="day" /></span>
                            <span><x-date :value="end($daily)['date']" format="day" /></span>
                        </p>
                    </div>
                @endif
            </div>
            <x-slot:footer>
                <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}" data-confirm="Excluir a enquete &quot;{{ $poll->title }}&quot; e todos os {{ $total }} votos? Não dá para desfazer.">
                    @csrf
                    @method('DELETE')
                    <x-button variant="danger" size="sm" icon="trash-2">Delete poll</x-button>
                </form>
            </x-slot:footer>
        </x-admin.card>
    </div>

    @if ($segments)
        <x-admin.card title="Quem votou" icon="users" flush>
            <x-slot:actions>
                <div class="mr-auto flex flex-wrap gap-1.5">
                    <x-admin.chip :href="route('admin.polls.show', $poll)" :active="$segment === 'vocation'">By vocation</x-admin.chip>
                    <x-admin.chip :href="route('admin.polls.show', [$poll, 'segment' => 'level'])" :active="$segment === 'level'">Por level</x-admin.chip>
                </div>
            </x-slot:actions>
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>{{ $segment === 'level' ? 'Level' : 'Vocation' }}</th>
                        <th class="text-right">Accounts</th>
                        @foreach ($poll->options as $option)<th class="text-right">{{ Str::limit($option->text, 24) }}</th>@endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($segments as $row)
                        @php($top = max($row['counts'] ?: [0]))
                        <tr>
                            <td class="font-semibold">{{ $row['label'] }}</td>
                            <td class="text-right"><x-number :value="$row['voters']" /></td>
                            @foreach ($poll->options as $option)
                                @php($n = $row['counts'][$option->id] ?? 0)
                                <td @class(['text-right', 'font-semibold text-link' => $n > 0 && $n === $top])>
                                    <x-number :value="$row['voters'] ? $n / $row['voters'] * 100 : 0" />%
                                    <span class="text-[10px] text-muted">({{ $n }})</span>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <x-slot:footer>
                <p class="text-[11px] text-muted">Each account enters by the highest-level character you have today.{{ $poll->type === 'ranked' ? ' In the ranking, count the first choice.' : '' }} The most voted option of each line is highlighted.</p>
            </x-slot:footer>
        </x-admin.card>
    @endif
@endsection
