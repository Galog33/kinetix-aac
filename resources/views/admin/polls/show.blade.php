@extends('layouts.admin')

@section('title', __('Enquete'))

@php
    $total = $voters;
@endphp

@section('header')
    <x-admin.page-header :title="$poll->title" :crumbs="[__('Conteúdo') => null, __('Enquetes') => route('admin.polls')]">
        <x-slot:badges><x-badge :variant="$poll->statusVariant()" soft>{{ $poll->statusLabel() }}</x-badge></x-slot:badges>
        <x-slot:actions>
            @if ($poll->status() !== 'scheduled')
                <x-button variant="secondary" size="sm" :href="route('polls.show', $poll)" icon="eye" target="_blank">{{ __('Ver no site') }}</x-button>
            @endif
            @if ($poll->status() === 'open')
                <form method="POST" action="{{ route('admin.polls.close', $poll) }}" data-confirm="{{ __('Encerrar a enquete agora? Ninguém mais poderá votar e o resultado fica público.') }}">
                    @csrf
                    <x-button variant="secondary" size="sm" icon="lock">{{ __('Encerrar agora') }}</x-button>
                </form>
            @endif
            <x-button variant="secondary" size="sm" :href="route('admin.polls.create', ['from' => $poll->id])" icon="copy">{{ __('Duplicar') }}</x-button>
            <x-button size="sm" :href="route('admin.polls.edit', $poll)" icon="pencil">{{ __('Editar') }}</x-button>
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="vote"><strong><x-number :value="$total" /></strong> {{ __(__('votos')) }}</x-admin.meta>
            <x-admin.meta icon="list"><strong>{{ $poll->options->count() }}</strong> {{ __('opções') }}</x-admin.meta>
            <x-admin.meta icon="list-checks">{{ $poll->typeLabel() }}@if ($poll->type === 'multiple' && $poll->max_choices) {{ __('(até') }} {{ $poll->max_choices }})@endif</x-admin.meta>
            <x-admin.meta icon="shield">{{ $poll->rules() ? ucfirst(implode(', ', $poll->rules())) : __('Qualquer conta vota') }}</x-admin.meta>
            @if ($poll->featured)<x-admin.meta icon="star">{{ __('Em destaque no site e no client') }}</x-admin.meta>@endif
            @if ($poll->rewardLabel())<x-admin.meta icon="gift">{{ ucfirst($poll->rewardLabel()) }} · <x-number :value="$rewardsPaid" /> {{ __('coins pagas até agora') }}</x-admin.meta>@endif
            <x-admin.meta icon="eye">{{ __('Resultado:') }} {{ mb_strtolower($poll::RESULTS[$poll->results_visibility] ?? '') }}{{ $poll->allow_vote_change ? ' · pode trocar o voto' : '' }}</x-admin.meta>
            <x-admin.meta icon="calendar"><x-date :value="$poll->starts_at" /> {{ __('até') }} <x-date :value="$poll->ends_at" /></x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    @php
        $maxDay = max(1, collect($daily)->max('votes') ?? 0);
    @endphp
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="{{ __('Resultado') }}" icon="chart-bar">
            @if ($poll->description)<p class="mb-3 whitespace-pre-line text-xs">{{ $poll->description }}</p>@endif

            @if ($poll->options->isEmpty())
                <p class="text-xs text-muted">{{ __('Esta enquete não tem opções.') }}</p>
            @elseif ($total === 0)
                <x-admin.empty icon="vote">{{ $poll->status() === 'scheduled' ? __('A votação ainda não começou.') : __('Ninguém votou ainda.') }}</x-admin.empty>
                <ol class="list-decimal space-y-0.5 pl-5 text-xs">
                    @foreach ($poll->options as $option)<li>{{ $option->text }}</li>@endforeach
                </ol>
            @elseif ($poll->type === 'ranked')
                <x-poll.ranked :options="$poll->options" :result="$ranked" :open="$poll->isOpen()" />
            @else
                <x-poll.results :options="$poll->options" :counts="$counts" :total="$voters" :correct="$poll->correctOption()?->id" />
                @if ($poll->type === 'quiz' && $poll->correctOption())
                    <p class="mt-2 text-[11px] text-muted"><strong class="text-success"><x-number :value="$voters ? ($counts[$poll->correctOption()->id] ?? 0) / $voters * 100 : 0" :decimals="1" />%</strong> {{ __('acertaram.') }}</p>
                @endif
                @if ($poll->type === 'multiple')<p class="mt-2 text-[11px] text-muted"><x-number :value="$counts->sum()" /> {{ __('escolhas de') }} <x-number :value="$voters" /> {{ __('contas; as porcentagens são sobre as contas.') }}</p>@endif
            @endif
            @if ($poll->status() === 'open' && $poll->results_visibility !== 'always')
                <p class="mt-3 text-[11px] text-muted">{{ __('No site, o resultado só aparece') }} {{ $poll->results_visibility === 'after_close' ? __('quando a enquete terminar') : __('para quem já votou ou depois que a enquete terminar') }}.</p>
            @endif
        </x-admin.card>

        <x-admin.card :title="__('Andamento')" icon="activity">
            <div class="space-y-4">
                <div>
                    <div class="flex items-baseline justify-between gap-2 text-xs">
                        <span class="font-semibold">{{ $poll->timeLabel() }}</span>
                        <span class="text-muted">{{ $poll->progress() }}%</span>
                    </div>
                    <x-progress :value="$poll->progress()" :label="__(':progress% do período', ['progress' => $poll->progress()])" class="mt-1" />
                    <p class="mt-1 flex justify-between text-[10px] text-muted">
                        <span><x-date :value="$poll->starts_at" format="d/m H:i" /></span>
                        <span><x-date :value="$poll->ends_at" format="d/m H:i" /></span>
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <x-stat label="{{ __('Votos') }}"><x-number :value="$total" /></x-stat>
                    <x-stat label="{{ __('Últimas 24 h') }}"><x-number :value="$lastDay" /></x-stat>
                </div>

                @if ($daily)
                    <div>
                        <p class="mb-1 text-[11px] font-semibold text-muted">{{ __('Votos por dia') }}</p>
                        <div class="rt-admin-daybars" role="img" aria-label="{{ __('Votos por dia, de :daily a :daily2', ['daily' => $daily[0]['date']->format('d/m'), 'daily2' => end($daily)['date']->format('d/m')]) }}">
                            @foreach ($daily as $day)
                                <span title="{{ $day['date']->format('d/m') }}: {{ $day['votes'] }} {{ $day['votes'] === 1 ? __('voto') : __('votos') }}" style="height: {{ max(4, round($day['votes'] / $maxDay * 100)) }}%" @class(['is-empty' => $day['votes'] === 0])></span>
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
                <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}" data-confirm="{{ __('Excluir a enquete ":title" e todos os :total votos? Não dá para desfazer.', ['title' => $poll->title, 'total' => $total]) }}">
                    @csrf
                    @method('DELETE')
                    <x-button variant="danger" size="sm" icon="trash-2">{{ __('Excluir enquete') }}</x-button>
                </form>
            </x-slot:footer>
        </x-admin.card>
    </div>

    @if ($segments)
        <x-admin.card :title="__('Quem votou')" icon="users" flush>
            <x-slot:actions>
                <div class="mr-auto flex flex-wrap gap-1.5">
                    <x-admin.chip :href="route('admin.polls.show', $poll)" :active="$segment === 'vocation'">{{ __('Por vocação') }}</x-admin.chip>
                    <x-admin.chip :href="route('admin.polls.show', [$poll, 'segment' => 'level'])" :active="$segment === 'level'">{{ __('Por level') }}</x-admin.chip>
                </div>
            </x-slot:actions>
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>{{ $segment === 'level' ? 'Level' : __('Vocação') }}</th>
                        <th class="text-right">{{ __('Contas') }}</th>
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
                <p class="text-[11px] text-muted">{{ __('Cada conta entra pelo personagem de maior level que tem hoje.') }}{{ $poll->type === 'ranked' ? ' '.__('No ranking, conta a 1ª escolha.') : '' }} {{ __('A opção mais votada de cada linha fica destacada.') }}</p>
            </x-slot:footer>
        </x-admin.card>
    @endif
@endsection
