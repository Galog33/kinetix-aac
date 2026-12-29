@extends('layouts.admin')

@section('title', __('Enquetes'))

@section('header')
    <x-admin.page-header title="{{ __('Enquetes') }}" :crumbs="[__('Conteúdo') => null]" description="{{ __('Votações abertas aos jogadores no site.') }}">
        <x-slot:actions>
            <x-button variant="success" size="sm" :href="route('admin.polls.create')" icon="plus">{{ __('Nova enquete') }}</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.polls', array_filter(['search' => $search]))" :active="$status === ''" :count="$counts['']">{{ __('Todas') }}</x-admin.chip>
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.polls', array_filter(['status' => $key, 'search' => $search]))" :active="$status === $key" :count="$counts[$key] ?? 0">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <x-search-bar :action="route('admin.polls')" :value="$search" placeholder="{{ __('Buscar pelo título') }}" :keep="['status' => $status]" />
        </x-slot:actions>

        @if ($polls->isEmpty())
            <x-admin.empty icon="vote">
                @if ($counts[''] === 0)
                    {{ __('Nenhuma enquete criada ainda. Enquetes aparecem em /polls e cada conta vota uma vez.') }}
                    <span class="mt-2 block"><x-button variant="success" size="sm" :href="route('admin.polls.create')" icon="plus">{{ __('Criar a primeira enquete') }}</x-button></span>
                @else
                    {{ __('Nenhuma enquete encontrada com esses filtros.') }}
                @endif
            </x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>{{ __('Enquete') }}</th>
                        <th>{{ __('Situação') }}</th>
                        <th>{{ __('Período') }}</th>
                        <th>{{ __('Resultado') }}</th>
                        <th class="text-right"><span class="sr-only">{{ __('Ações') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($polls as $poll)
                        @php($leader = $leaders[$poll->id] ?? null)
                        <tr data-href="{{ route('admin.polls.show', $poll) }}" class="cursor-pointer">
                            <td class="max-w-md whitespace-normal">
                                <a href="{{ route('admin.polls.show', $poll) }}" class="rt-link font-semibold">{{ $poll->title }}</a>
                                @if ($poll->featured)<x-badge variant="gold" soft icon="star">{{ __('Destaque') }}</x-badge>@endif
                                @if ($poll->reward_coins > 0)<x-badge variant="gold" soft icon="gift">{{ $poll->reward_coins }} coins</x-badge>@endif
                                <span class="block text-[11px] text-muted">
                                    {{ $poll->typeLabel() }} · {{ $poll->options->count() }} {{ __('opções ·') }} {{ $poll->rules() ? implode(', ', $poll->rules()) : __('qualquer conta vota') }}
                                </span>
                            </td>
                            <td>
                                <x-badge :variant="$poll->statusVariant()" soft>{{ $poll->statusLabel() }}</x-badge>
                                <span class="mt-0.5 block text-[11px] text-muted">{{ $poll->timeLabel() }}</span>
                            </td>
                            <td class="whitespace-nowrap text-[11px]">
                                <span class="block"><x-date :value="$poll->starts_at" /></span>
                                <span class="block text-muted">{{ __('até') }} <x-date :value="$poll->ends_at" /></span>
                                @if ($poll->status() === 'open')
                                    <x-progress :value="$poll->progress()" :label="__(':progress% do período', ['progress' => $poll->progress()])" class="mt-1 w-28" />
                                @endif
                            </td>
                            <td class="max-w-xs whitespace-normal text-[11px]">
                                <span class="block font-semibold"><x-number :value="$poll->voters_count" /> {{ $poll->voters_count === 1 ? __('voto') : __('votos') }}</span>
                                @if ($leader)
                                    <span class="block text-muted">{{ $poll->type === 'ranked' ? __('Mais 1ª escolhas') : ($poll->status() === 'closed' ? __('Venceu') : __('Na frente')) }}: <span class="text-ink">{{ $leader['text'] }}</span> (<x-number :value="$leader['pct']" :decimals="1" />%)</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1">
                                    @if ($poll->status() !== 'scheduled')
                                        <x-button variant="secondary" size="sm" :href="route('polls.show', $poll)" icon="external-link" target="_blank" :aria-label="__('Ver :title no site', ['title' => $poll->title])" :title="__('Ver no site')" />
                                    @endif
                                    <x-button variant="secondary" size="sm" :href="route('admin.polls.edit', $poll)" icon="pencil" :aria-label="__('Editar :title', ['title' => $poll->title])" title="{{ __('Editar') }}" />
                                    <x-button size="sm" :href="route('admin.polls.show', $poll)" icon="chart-bar" :aria-label="__('Resultado de :title', ['title' => $poll->title])" title="{{ __('Resultado') }}" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($polls->hasPages())
            <x-slot:footer><x-pagination :paginator="$polls" label="{{ __('enquetes') }}" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
