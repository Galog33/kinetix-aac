@extends('layouts.app')

@section('title', 'Account Pendencies')

@section('content')
    <x-panel title="Account Pendencies" icon="list-checks">
        <x-status />
        <x-back-link :href="route('account')" class="mb-3">Back to Account</x-back-link>

        @if ($pending->isEmpty())
            <x-empty icon="circle-check">
                It's all up to date with your account.
            </x-empty>
        @else
            <p class="mb-3 text-xs text-muted">The staff asked for the shares below. Solve each one until the deadline.</p>
            <div class="space-y-2">
                @foreach ($pending as $requirement)
                    <x-card class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-icon :name="$requirement->typeIcon()" class="h-4 w-4" />
                            <span class="text-xs font-semibold">{{ $requirement->typeLabel() }}@if ($requirement->player_name): {{ $requirement->player_name }}@endif</span>
                            <x-badge :variant="$requirement->statusVariant()" soft class="ml-auto">{{ $requirement->statusLabel() }}</x-badge>
                        </div>
                        <p class="whitespace-pre-line text-xs">{{ $requirement->message }}</p>
                        <p class="text-[10px] text-muted">
                            Time limit: <x-date :value="$requirement->due_at" />. {{ $requirement->isOverdue() && $requirement->type === 'rename_character'
                                ? 'The deadline has expired and the character is blocked until you change the name.'
                                : 'If the deadline expires: '.$requirement->consequence() }}
                        </p>
                        <div class="flex flex-wrap gap-2 border-t border-line pt-2">
                            @switch($requirement->type)
                                @case('rename_character')
                                    <x-button size="sm" icon="pencil-line" :href="route('account.requirements.rename', $requirement)">Change name</x-button>
                                    @break
                                @case('acknowledge_warning')
                                    <form method="POST" action="{{ route('account.requirements.acknowledge', $requirement) }}">
                                        @csrf
                                        <x-button size="sm" variant="success" icon="check">Li e entendi</x-button>
                                    </form>
                                    @break
                                @case('enable_two_factor')
                                    <x-button size="sm" icon="shield-check" :href="route('account.manage').'#2fa'">Activate now</x-button>
                                    @break
                            @endswitch
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    </x-panel>

    @if ($history->isNotEmpty())
        <x-panel title="Resolvidas" icon="history">
            <x-table scroll>
                <thead><tr><th>Pendence</th><th>Result</th><th>Date</th></tr></thead>
                <tbody>
                    @foreach ($history as $requirement)
                        <tr>
                            <td>{{ $requirement->typeLabel() }}@if ($requirement->player_name) <span class="text-muted">({{ $requirement->player_name }})</span>@endif</td>
                            <td>{{ $requirement->resolution }}</td>
                            <td class="whitespace-nowrap"><x-date :value="$requirement->resolved_at" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-panel>
    @endif
@endsection
