@extends('layouts.admin')

@section('title', 'Alertas no Discord')

@section('header')
    <x-admin.page-header title="Alertas no Discord" :crumbs="['Sistema' => null]"
        description="Automatic warnings on a staff channel, checked every 5 minutes. Each problem is warned once; several of the same type go together." />
@endsection

@section('content')
    <x-alert error="alerts" />

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <x-admin.card title="Situation" icon="bell-ring" class="self-start">
            @if ($enabled)
                <x-alert type="success" title="Alertas ligados">
                    The webhook is configured.{{ $hasRole ? ' When a world falls, the configured position is marked.' : ' No position is marked when a world falls (OT_ALERTS_DISCORD_ROLE empty).' }}
                </x-alert>
            @else
                <x-alert type="warning" title="Alertas desligados">
                    On Discord: Staff channel settings › Integrations › Webhooks › New webhook › Copy URL.
                    Cole a URL em <code>OT_ALERTS_DISCORD_WEBHOOK</code> on .env server. Optional: the ID of a position in <code>OT_ALERTS_DISCORD_ROLE</code> to mark it when a world falls.
                </x-alert>
            @endif
            <form method="POST" action="{{ route('admin.alerts.test') }}" class="mt-3">
                @csrf
                <x-button variant="secondary" icon="send" :disabled="! $enabled">Send test message</x-button>
            </form>
        </x-admin.card>

        <x-admin.card title="What is warned" icon="list-checks" flush class="self-start">
            <x-table variant="info">
                <tbody>
                    <tr><th>World offline</th><td>Two consecutive status checks without a response (about five minutes). Sends another alert when the world returns.@if ($openOutages) <x-badge variant="danger" soft>{{ $openOutages }} open</x-badge>@endif</td></tr>
                    <tr><th>Request paid without credit</th><td>Paid for more than {{ config('ot.alerts.uncredited_minutes') }} Min and the coins or the VIP aren't in yet.</td></tr>
                    <tr><th>Ticket out of date</th><td>Urgent or high priority with no response from the staff on time.</td></tr>
                    <tr><th>Fraude grave</th><td>New gravity alert "Severe" on anti-fraud.</td></tr>
                    <tr><th>Coins approval</th><td>New request for adjustment of coins waiting for another person on the staff to approve.</td></tr>
                    <tr><th>Cumulative complaints</th><td>Character with {{ config('ot.tickets.report_hot') }} or more open complaints.</td></tr>
                </tbody>
            </x-table>
        </x-admin.card>
    </div>

    <x-admin.card title="Warnings sent" icon="history" flush>
        @if ($alerts->isEmpty())
            <x-admin.empty icon="bell">No notice sent yet.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Sent in</th><th>Type</th><th>Warning</th><th>Resolvido</th></tr></thead>
                <tbody>
                    @foreach ($alerts as $alert)
                        <tr>
                            <td class="whitespace-nowrap"><x-date :value="$alert->sent_at" /></td>
                            <td class="whitespace-nowrap">{{ $alert->kindLabel() }}</td>
                            <td>{{ str($alert->title)->replaceMatches('/\[(.*?)\]\(.*?\)/', '$1') }}</td>
                            <td class="whitespace-nowrap">
                                @if ($alert->kind !== 'world_down')
                                    <span class="text-muted">—</span>
                                @elseif ($alert->resolved_at)
                                    <x-date :value="$alert->resolved_at" format="d/m H:i" />
                                @else
                                    <x-badge variant="danger" soft>Still out of the air</x-badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <x-pagination :paginator="$alerts" label="Warning pages" class="p-3" />
        @endif
    </x-admin.card>
@endsection
