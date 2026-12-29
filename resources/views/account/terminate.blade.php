@extends('layouts.app')

@section('title', 'Delete Account')

@section('content')
    <x-panel title="Account Deletion" icon="file-warning">
        <x-status />
        <x-slot:actions><a href="{{ route('account.manage') }}" class="lg-back"><x-icon name="arrow-right" class="w-3 h-3 rotate-180" />Back</a></x-slot:actions>

        @if ($scheduled)
            <x-alert type="warning" icon="hourglass" title="Scheduled exclusion" class="text-xs"><p>Your account will be deleted at <strong><x-date :value="$scheduled->delete_at" /></strong>. Até lá você continua jogando normalmente e pode cancelar a qualquer momento.</p></x-alert>
            <form method="POST" action="{{ route('account.terminate.cancel') }}" class="mt-3 flex justify-center">
                @csrf
                <x-button icon="refresh">Cancel Delete</x-button>
            </form>
        @else
            <x-alert type="warning" icon="file-warning" title="Attention: this action is permanent" class="mb-3 text-xs"><p>After {{ $days }} {{ $days === 1 ? 'dia' : 'dias' }}, the account and all of her characters are deleted and cannot be recovered. Coins, VIP time and items are also lost without refund. During the wait you can cancel.</p></x-alert>

            <p class="mb-1 text-xs font-semibold">Characters that will be excluded ({{ $characters->count() }})</p>
            @if ($characters->isEmpty())
                <p class="mb-3 text-xs text-muted">No character.</p>
            @else
                <ul class="mb-3 flex flex-wrap gap-1.5 text-[11px]">
                    @foreach ($characters as $c)<li class="tm-chip">{{ $c->name }} <span class="text-muted">({{ $c->level }})</span></li>@endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('account.terminate') }}">
                @csrf
                <x-table variant="info">
                    <tbody>
                        <tr>
                            <th><label for="password" class="inline-flex items-center gap-1"><x-icon name="lock" class="w-3 h-3" />Password:</label></th>
                            <td>
                                <x-field name="password" type="password" autocomplete="current-password" required class="py-1 max-w-xs" placeholder="Enter your account password" />
                            </td>
                        </tr>
                        <tr>
                            <th>Confirmation:</th>
                            <td>
                                <x-checkbox name="confirm" required>I understand that the account and all the characters will be permanently deleted.</x-checkbox>
                            </td>
                        </tr>
                    </tbody>
                </x-table>
                <div class="mt-3 flex justify-center gap-2">
                    <x-button variant="danger" icon="file-warning">Request Deletion</x-button>
                    <x-button variant="secondary" :href="route('account.manage')">Back</x-button>
                </div>
            </form>
        @endif
    </x-panel>
@endsection
