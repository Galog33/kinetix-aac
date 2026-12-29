@extends('layouts.admin')

@section('title', 'Agenda')

@php
    $local = fn ($date) => $date?->format('Y-m-d\TH:i');
    $stateBadges = ['active' => ['Now', 'success'], 'scheduled' => ['Marked', 'info']];
    $durations = ['30 min' => 1 / 48, '1 hora' => 1 / 24, '2 horas' => 1 / 12, '1 dia' => 1, '2 dias' => 2, '7 dias' => 7];
@endphp

@section('header')
    <x-admin.page-header title="Agenda" :crumbs="['Content' => null]"
        description="Events and maintenances with scheduled day and time. They appear in the website and client calendar of the game, and the notice at the top of the site comes in and out alone.">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="calendar-days" :href="route('events')">View Calendar</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <x-alert type="info">The schedule only warns players. Connecting the event or stopping the server continues to be done in Canary.</x-alert>

    <x-admin.card :title="$editing ? 'Edit' : 'Synchronising folder'" :icon="$editing ? 'pencil' : 'calendar-plus'">
        <form method="POST" action="{{ $editing ? route('admin.schedule.update', $editing) : route('admin.schedule.store') }}" class="space-y-3">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[2fr_1fr]">
                <x-field name="title" label="Name" mark="required" minlength="3" maxlength="60" required :value="$source?->title" placeholder="E.g. Server Update" />
                <x-form-select name="type" label="Type" mark="required" :options="$types" :selected="$source?->type ?? 'maintenance'" />
            </div>
            <x-textarea name="description" label="Description" mark="optional" rows="2" maxlength="300" :value="$source?->description"
                placeholder="The one that changes for the player." />
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="starts_at" type="datetime-local" label="Start" mark="required" required :value="$local($source?->starts_at)" />
                <div>
                    <x-field name="ends_at" type="datetime-local" label="The End" mark="required" required :value="$local($source?->ends_at)" hint="In maintenance, it's the expected lap." />
                    <div class="mt-1.5 flex flex-wrap gap-1">
                        @foreach ($durations as $label => $days)
                            <button type="button" class="rt-admin-chip" data-date-add="{{ $days }}" data-date-from="starts_at" data-date-to="ends_at" data-date-now="{{ $local(now()) }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-form-select name="notice_hours" label="Warning at the top of the site" :options="$noticeHours" placeholder="No warning"
                    :selected="$source ? $source->notice_hours : 24" hint="Stay until the end. The player can close, less during maintenance." />
                @if ($worlds)
                    <x-form-select name="world_id" label="World" :options="$worlds" placeholder="All" :selected="$source?->world_id" />
                @endif
            </div>
            <div class="flex justify-end gap-2">
                @if ($source)
                    <x-button variant="secondary" size="sm" :href="route('admin.schedule')">Cancel</x-button>
                @endif
                <x-button size="sm" :icon="$editing ? 'save' : 'calendar-plus'">{{ $editing ? 'Save' : 'Marcar' }}</x-button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Next" icon="calendar-clock" flush>
        @if ($upcoming->isEmpty())
            <x-admin.empty icon="calendar-clock">Nothing marked.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Event</th><th>When</th><th>Warning</th><th>Por</th><th>Actions</th></tr></thead>
                <tbody>
                    @foreach ($upcoming as $event)
                        <tr>
                            <td class="min-w-52 align-top">
                                <x-badge :variant="$stateBadges[$event->state()][1]" soft>{{ $stateBadges[$event->state()][0] }}</x-badge>
                                <x-badge :variant="$event->isMaintenance() ? 'warning' : 'neutral'" soft>{{ $event->typeLabel() }}</x-badge>
                                <span class="mt-1 block font-semibold">{{ $event->title }}</span>
                                @if ($event->worldLabel())<span class="block text-[11px] text-muted">{{ $event->worldLabel() }}</span>@endif
                            </td>
                            <td class="align-top whitespace-nowrap">
                                <x-date :value="$event->starts_at" /><span class="block text-muted">until <x-date :value="$event->ends_at" /></span>
                            </td>
                            <td class="align-top whitespace-nowrap">{{ $noticeHours[$event->notice_hours] ?? 'No warning' }}</td>
                            <td class="align-top">{{ $event->author?->name ?? '—' }}</td>
                            <td class="align-top">
                                <div class="flex gap-1.5">
                                    <x-button variant="secondary" size="sm" icon="pencil" :href="route('admin.schedule', ['edit' => $event->id])">Edit</x-button>
                                    @if ($event->state() === 'active')
                                        <form method="POST" action="{{ route('admin.schedule.end', $event) }}" data-confirm="The warning goes off the site.">
                                            @csrf
                                            <x-button variant="secondary" size="sm" icon="square">Encerrar</x-button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.schedule.destroy', $event) }}" data-confirm="Delete from the calendar? Add from the site calendar.">
                                        @csrf @method('DELETE')
                                        <x-button variant="danger" size="sm" icon="trash-2" aria-label="Delete" data-tooltip="Excluir" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>

    @if ($ended->isNotEmpty())
        <x-admin.card title="Encerrados" icon="history" flush>
            <x-table scroll>
                <thead><tr><th>Event</th><th>Type</th><th>When</th><th>Por</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($ended as $event)
                        <tr>
                            <td>{{ $event->title }}</td>
                            <td>{{ $event->typeLabel() }}</td>
                            <td class="whitespace-nowrap text-[11px]"><x-date :value="$event->starts_at" /> → <x-date :value="$event->ends_at" /></td>
                            <td>{{ $event->author?->name ?? '—' }}</td>
                            <td class="text-right"><x-button variant="secondary" size="sm" icon="copy" :href="route('admin.schedule', ['copy' => $event->id])">Repeat</x-button></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    @endif
@endsection
