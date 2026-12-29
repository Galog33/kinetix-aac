@extends('layouts.admin')

@section('title', 'Frozen accounts')

@section('header')
    <x-admin.page-header title="Frozen accounts" :crumbs="['Jogadores' => null]"
        description="Accounts locked while the staff investigates. To freeze, open the account file, Security tab." />
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($filters as $key => $label)
                    <x-admin.chip :href="route('admin.freezes', ['filter' => $key])" :active="$filter === $key" :count="$counts[$key] ?? null" :alert="$key === 'due'">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
        </x-slot:actions>

        @if ($freezes->isEmpty())
            <x-admin.empty icon="snowflake">{{ $filter === 'lifted' ? 'No accounts released yet.' : 'No account under review.' }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th>Level</th>
                        <th>Reason</th>
                        <th>Congelada</th>
                        <th>{{ $filter === 'lifted' ? 'Liberada' : 'Review until' }}</th>
                        <th>Ticket</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($freezes as $freeze)
                        <tr>
                            <td><a href="{{ route('admin.players.show', $freeze->account_id) }}" class="rt-link font-semibold">{{ $freeze->account?->name ?? '#'.$freeze->account_id }}</a></td>
                            <td><x-badge :variant="$freeze->blocksGame() ? 'danger' : 'warning'" soft icon="snowflake">{{ $freeze->levelLabel() }}</x-badge></td>
                            <td class="max-w-xs whitespace-normal text-[11px]">{{ $freeze->reason }}</td>
                            <td class="whitespace-nowrap text-[11px]">
                                <x-date :value="$freeze->created_at" />
                                <span class="block text-muted">por {{ $freeze->frozenBy?->name ?? '—' }}</span>
                            </td>
                            <td class="whitespace-nowrap text-[11px]">
                                @if ($freeze->isActive())
                                    @if ($freeze->isDueForReview())
                                        <x-badge variant="danger" soft icon="clock"><x-date :value="$freeze->review_at" format="date" /></x-badge>
                                    @else
                                        <x-date :value="$freeze->review_at" format="date" />
                                    @endif
                                @else
                                    <x-date :value="$freeze->lifted_at" />
                                    <span class="block text-muted">por {{ $freeze->liftedBy?->name ?? '—' }}</span>
                                    @if ($freeze->lift_reason)<span class="block max-w-xs whitespace-normal text-muted">“{{ $freeze->lift_reason }}”</span>@endif
                                @endif
                            </td>
                            <td>
                                @if ($freeze->ticket_id)
                                    @can('tickets.reply')
                                        <a href="{{ route('admin.tickets.show', $freeze->ticket_id) }}" class="rt-link">#{{ $freeze->ticket_id }}</a>
                                    @else
                                        #{{ $freeze->ticket_id }}
                                    @endcan
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($freezes->hasPages())
                <x-pagination :paginator="$freezes" label="accounts" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">Freeze does not drop who is already inside the game: the lock is worth from the next login.</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
