@extends('layouts.admin')

@section('title', __('Fila de denúncias'))

@section('header')
    <x-admin.page-header title="{{ __('Fila de denúncias') }}" :crumbs="[__('Suporte') => null]"
        description="{{ __('Denúncias em aberto (do jogo e do site) juntas pelo personagem denunciado. Abra o caso, decida uma vez e todas as pessoas que denunciaram recebem a resposta.') }}" />
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <form method="GET" action="{{ route('admin.reports') }}" class="ml-auto flex gap-1.5">
                <x-select name="violation" :options="$violations" :selected="$violation" placeholder="{{ __('Todas as violações') }}" aria-label="{{ __('Violação') }}" class="w-64" />
                <x-button size="sm" icon="search" class="h-[30px]" :aria-label="__('Filtrar')" />
            </form>
        </x-slot:actions>

        @if ($groups->isEmpty())
            <x-admin.empty icon="flag">{{ __('Nenhuma denúncia em aberto') }}{{ $violation ? ' '.__('com essa violação') : '' }}.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr><th>{{ __('Denunciado') }}</th><th class="text-right">{{ __('Denúncias') }}</th><th>{{ __('Violações') }}</th><th>{{ __('Antecedentes') }}</th><th>{{ __('Última denúncia') }}</th></tr>
                </thead>
                <tbody>
                    @foreach ($groups as $group)
                        <tr data-href="{{ route('admin.reports.show', ['name' => $group->name]) }}">
                            <td>
                                <a href="{{ route('admin.reports.show', ['name' => $group->name]) }}" class="rt-link font-semibold">{{ $group->name }}</a>
                                <span class="mt-0.5 flex flex-wrap gap-1">
                                    @if (! $group->player)
                                        <x-badge variant="neutral" soft>{{ __('Personagem não existe mais') }}</x-badge>
                                    @else
                                        <span class="text-[10px] text-muted">{{ __('Nível') }} {{ $group->player->level }}</span>
                                        @if ($group->player->online)<x-badge variant="success" soft>Online</x-badge>@endif
                                        @if ($group->banned)<x-badge variant="danger" soft icon="gavel">{{ __('Banida') }}</x-badge>@endif
                                    @endif
                                </span>
                            </td>
                            <td class="text-right">
                                <x-badge :variant="$group->reports >= $hot ? 'danger' : 'neutral'" :soft="$group->reports < $hot">{{ $group->reports }}</x-badge>
                                <span class="block text-[10px] text-muted">{{ __('de') }} {{ $group->reporters }} {{ $group->reporters === 1 ? __('pessoa') : __('pessoas') }}</span>
                            </td>
                            <td class="max-w-xs whitespace-normal">
                                @foreach ($group->violations as $key => $total)
                                    <x-badge variant="warning" soft class="mb-0.5">{{ $violations[$key] ?? $key }} · {{ $total }}</x-badge>
                                @endforeach
                            </td>
                            <td class="text-[11px]">
                                @if ($group->pastBans || $group->pastReports)
                                    @if ($group->pastBans)<span class="block text-danger">{{ $group->pastBans }} {{ __('banimento(s) antes') }}</span>@endif
                                    @if ($group->pastReports)<span class="block text-muted">{{ $group->pastReports }} {{ __('denúncia(s) já encerrada(s)') }}</span>@endif
                                @else
                                    <span class="text-muted">{{ __('Nenhum') }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-[11px]"><x-date :value="$group->last" /><span class="block text-muted"><x-date :value="$group->last" format="relative" /></span></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($groups->hasPages())
                <x-pagination :paginator="$groups" :label="__('denunciados')" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">{{ __('Ordem: mais pessoas diferentes denunciando primeiro. Vermelho:') }} {{ $hot }} {{ __('ou mais denúncias em aberto.') }}</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
