@extends('layouts.admin')

@section('title', 'Complaints queue')

@section('header')
    <x-admin.page-header title="Complaints queue" :crumbs="['Suporte' => null]"
        description="Open complaints (of the game and the site) together by the reported character. Open the case, decide once and all the people who denounced receive the answer." />
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <form method="GET" action="{{ route('admin.reports') }}" class="ml-auto flex gap-1.5">
                <x-select name="violation" :options="$violations" :selected="$violation" placeholder="All violations" aria-label="Violation" class="w-64" />
                <x-button size="sm" icon="search" class="h-[30px]" aria-label="Filtrar" />
            </form>
        </x-slot:actions>

        @if ($groups->isEmpty())
            <x-admin.empty icon="flag">No open complaint{{ $violation ? ' With this violation' : '' }}.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr><th>Denunciado</th><th class="text-right">Complaint</th><th>Violations</th><th>Antecedentes</th><th>Last complaint</th></tr>
                </thead>
                <tbody>
                    @foreach ($groups as $group)
                        <tr data-href="{{ route('admin.reports.show', ['name' => $group->name]) }}">
                            <td>
                                <a href="{{ route('admin.reports.show', ['name' => $group->name]) }}" class="rt-link font-semibold">{{ $group->name }}</a>
                                <span class="mt-0.5 flex flex-wrap gap-1">
                                    @if (! $group->player)
                                        <x-badge variant="neutral" soft>Character no longer exists</x-badge>
                                    @else
                                        <span class="text-[10px] text-muted">Level {{ $group->player->level }}</span>
                                        @if ($group->player->online)<x-badge variant="success" soft>Online</x-badge>@endif
                                        @if ($group->banned)<x-badge variant="danger" soft icon="gavel">Banida</x-badge>@endif
                                    @endif
                                </span>
                            </td>
                            <td class="text-right">
                                <x-badge :variant="$group->reports >= $hot ? 'danger' : 'neutral'" :soft="$group->reports < $hot">{{ $group->reports }}</x-badge>
                                <span class="block text-[10px] text-muted">from {{ $group->reporters }} {{ $group->reporters === 1 ? 'person' : 'people' }}</span>
                            </td>
                            <td class="max-w-xs whitespace-normal">
                                @foreach ($group->violations as $key => $total)
                                    <x-badge variant="warning" soft class="mb-0.5">{{ $violations[$key] ?? $key }} · {{ $total }}</x-badge>
                                @endforeach
                            </td>
                            <td class="text-[11px]">
                                @if ($group->pastBans || $group->pastReports)
                                    @if ($group->pastBans)<span class="block text-danger">{{ $group->pastBans }} ban(s) before</span>@endif
                                    @if ($group->pastReports)<span class="block text-muted">{{ $group->pastReports }} complaint(s) already closed</span>@endif
                                @else
                                    <span class="text-muted">None</span>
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
                <x-pagination :paginator="$groups" label="denunciados" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">Order: more different people reporting first. {{ $hot }} or more open complaints.</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
