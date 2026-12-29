@extends('layouts.app')

@section('title', 'Registration — '.$guild->name)

@section('content')
    <x-panel :title="'Registration — '.$guild->name" icon="scroll-text">
        <div class="mb-3">
            <x-back-link :href="route('guilds.show', $guild->name)">Back to the Guild</x-back-link>
        </div>
        <p class="mb-3 text-xs text-muted">What was done in the guild by the site. Only members see this record. War ends by kills or for a while happen in the game and appear on the Wars page.</p>

        @if ($events->isEmpty())
            <x-alert type="info">Nothing on record yet.</x-alert>
        @else
            <x-table>
                <thead><tr><th class="w-32">Date</th><th>Event</th></tr></thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td class="whitespace-nowrap text-muted"><x-date :value="$event->created_at" /></td>
                            <td><span class="inline-flex items-start gap-1.5"><x-icon :name="$event->icon()" class="mt-0.5 h-3.5 w-3.5 shrink-0" />{{ $event->text() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <x-pagination :paginator="$events" label="events" />
        @endif
    </x-panel>
@endsection
