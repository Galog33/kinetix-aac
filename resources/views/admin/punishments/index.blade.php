@extends('layouts.admin')

@section('title', 'Bans')

@php($fmt = fn ($date) => $date ? $date->format('d/m/Y H:i') : '—')

@section('header')
    <x-admin.page-header title="Bans" :crumbs="['Jogadores' => null]"
        description="Punishments saved to the server. To ban an account or block a name, open the account file, Security tab." />
@endsection

@section('content')
    @if ($tab === 'ips')
        <x-admin.card title="Banir IP" icon="network">
            <form method="POST" action="{{ route('admin.bans.ip') }}" class="grid grid-cols-1 items-end gap-3 md:grid-cols-[1fr_1.5fr_1.5fr_1fr_auto]"
                data-confirm="Everyone who comes in through it gets blocked, including the people who share the same internet.">
                @csrf
                <x-field name="ip" label="IP" placeholder="200.100.50.25" mark="required" required />
                <x-form-select name="reason" label="Reason" :options="$reasons" placeholder="Choose the reason" mark="required" required />
                <x-field name="details" label="Detalhe" maxlength="200" mark="optional" />
                <x-form-select name="days" label="Duration" :options="$durations" selected="7" />
                <x-button variant="danger" icon="gavel">Banir IP</x-button>
            </form>
        </x-admin.card>
    @endif

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($tabs as $key => $label)
                    <x-admin.chip :href="route('admin.bans', ['tab' => $key])" :active="$tab === $key" :count="$counts[$key] ?? null">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
        </x-slot:actions>

        @if ($rows->isEmpty())
            <x-admin.empty icon="gavel">{{ match ($tab) { 'ips' => 'No IP\'s banned.', 'namelocks' => 'No names blocked.', 'history' => 'No bans are closed.', default => 'No banished account.' } }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>{{ match ($tab) { 'ips' => 'IP', 'namelocks' => 'Character', default => 'Account' } }}</th>
                        <th>Reason</th>
                        <th>Since</th>
                        @if ($tab !== 'namelocks')<th>{{ $tab === 'history' ? 'Terminou' : 'Until' }}</th>@endif
                        <th>Por</th>
                        @if ($tab !== 'history')<th>Retirar</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>
                                @if ($tab === 'ips')
                                    <a href="{{ route('admin.players', ['q' => $row->ip_text]) }}" class="rt-link font-semibold" title="Accounts that entered through this IP">{{ $row->ip_text }}</a>
                                @elseif ($tab === 'namelocks')
                                    <a href="{{ route('admin.players.show', ['account' => $row->account_id, 'tab' => 'security']) }}" class="rt-link font-semibold">{{ $row->name }}</a>
                                @else
                                    <a href="{{ route('admin.players.show', ['account' => $row->account_id, 'tab' => 'security']) }}" class="rt-link font-semibold">{{ $row->account_name ?? '#'.$row->account_id }}</a>
                                @endif
                            </td>
                            <td class="max-w-xs whitespace-normal text-[11px]">{{ $row->reason ?: '—' }}</td>
                            <td class="whitespace-nowrap text-[11px]">{{ $fmt($row->since) }}</td>
                            @if ($tab !== 'namelocks')
                                <td class="whitespace-nowrap text-[11px]">
                                    @if ($row->until){{ $fmt($row->until) }}@else<x-badge variant="danger" soft>Permanente</x-badge>@endif
                                </td>
                            @endif
                            <td class="text-[11px]">{{ $row->banned_by_name ?? '—' }}</td>
                            @if ($tab !== 'history')
                                <td>
                                    <form method="POST" class="flex items-center gap-1.5" data-confirm="Withdraw this punishment?"
                                        action="{{ match ($tab) { 'ips' => route('admin.bans.ip.remove', $row->ip), 'namelocks' => route('admin.namelocks.remove', $row->player_id), default => route('admin.players.unban', $row->account_id) } }}">
                                        @csrf
                                        <x-input name="unban_reason" maxlength="255" required placeholder="Reason" aria-label="Reason to withdraw" class="w-40" />
                                        <x-button variant="secondary" size="sm" icon="lock-open" aria-label="Retirar" />
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($rows->hasPages())
                <x-pagination :paginator="$rows" label="bans" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">Who is banned while inside the game continues until exit: the lock is valid from the next login. Overrun bans the server moves to the history when restarting.</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
