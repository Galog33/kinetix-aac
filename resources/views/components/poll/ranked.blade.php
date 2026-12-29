@props(['options', 'result', 'ballot' => [], 'open' => false])
{{--
    Resultado de uma enquete de ranking (apuração por eliminação): a vencedora, a última rodada em barras e o resumo
    de cada rodada.

    Props:
    options: opções da enquete (PollOption)
    result: Poll::rankedResult() (rounds + winners)
    ballot: ids na ordem em que a conta logada votou (marca "seu voto" na 1ª escolha)
    open: enquete ainda aberta ("está na frente" em vez de "venceu")

    <x-poll.ranked :options="$poll->options" :result="$ranked" :ballot="$ballot" :open="$poll->isOpen()" />
--}}
@php
    $names = $options->pluck('text', 'id');
    $rounds = $result['rounds'];
    $last = end($rounds) ?: null;
    $winners = collect($result['winners'])->map(fn ($id) => $names[$id] ?? '?');
@endphp
<div {{ $attributes->class('space-y-3') }}>
    @if (! $last)
        <p class="text-xs text-muted">There are no votes yet.</p>
    @else
        <x-alert :type="$winners->count() === 1 ? 'success' : 'info'">
            @if ($winners->count() === 1)
                <strong>{{ $winners->first() }}</strong>
                @if ($open)
                    It's in the front.{{ count($rounds) === 1 ? '' : ' after '.count($rounds).' rodadas' }}.
                @else
                    {{ count($rounds) === 1 ? 'won already in the first round' : 'won in '.count($rounds).'ª rodada' }}.
                @endif
            @else
                {{ $open ? 'Empatadas no momento:' : 'Tie between' }} <strong>{{ $winners->join(', ', ' e ') }}</strong>.
            @endif
        </x-alert>

        <x-poll.results :options="$options->whereIn('id', array_keys($last['counts']))" :counts="$last['counts']" :total="$last['total']" :my-vote="$ballot[0] ?? null" />

        @if (count($rounds) > 1)
            <div>
                <p class="mb-1 text-[11px] font-semibold">How was the survey?</p>
                <ol class="space-y-1 text-[11px]">
                    @foreach ($rounds as $i => $round)
                        <li>
                            <span class="font-semibold">{{ $i + 1 }}ª rodada:</span>
                            <span class="text-muted">{{ collect($round['counts'])->sortDesc()->map(fn ($votes, $id) => ($names[$id] ?? '?').' '.$votes)->join(' · ') }}</span>
                            @if ($round['eliminated'])
                                — saiu {{ collect($round['eliminated'])->map(fn ($id) => $names[$id] ?? '?')->join(', ', ' e ') }}
                            @endif
                        </li>
                    @endforeach
                </ol>
                <p class="mt-1 text-[10px] text-muted">Each round leaves the least-voted option, and whoever had it first starts counting to the next option on their list, until one goes over 50%.</p>
            </div>
        @endif
    @endif
</div>
