@extends('layouts.app')

@section('title', 'Delete Character')

@section('content')
    <x-panel title="Delete Character" icon="trash-2">
        <x-back-link :href="route('account')" class="mb-3">Back to Account</x-back-link>

        @if ($scheduled)
            <x-card class="mb-3 text-xs">
                <p><strong>{{ $character->name }}</strong> is already scheduled for exclusion in <strong><x-date :value="$scheduled->delete_at" /></strong>.</p>
                <form method="POST" action="{{ route('account.characters.delete.cancel', $character->id) }}" class="mt-2">
                    @csrf
                    <x-button size="sm">Cancel Delete</x-button>
                </form>
            </x-card>
        @else
            <x-alert type="error" icon="triangle-alert" title="Warning" class="mb-3 text-[11px]"><p>You're about to schedule <strong>{{ $character->name }}</strong> for deletion. The character will be permanently deleted after the waiting period{{ $days > 0 ? " de {$days} ".($days === 1 ? 'dia' : 'dias') : '' }}. Você pode cancelar esta operação antes da data de exclusão.</p></x-alert>

            <form method="POST" action="{{ route('account.characters.destroy', $character->id) }}" data-require-filled>
                @csrf
                @method('DELETE')
                <x-table variant="info">
                    <tbody>
                        <tr><th>Character</th><td>{{ $character->name }}</td></tr>
                        <tr>
                            <th><label for="password" class="inline-flex items-center gap-1"><x-icon name="lock" class="w-3 h-3" />Password:</label></th>
                            <td>
                                <x-field name="password" type="password" autocomplete="current-password" required class="py-1 max-w-xs" placeholder="Enter your account password" />
                            </td>
                        </tr>
                    </tbody>
                </x-table>
                <div class="mt-3 flex justify-center gap-2">
                    <x-button variant="danger" size="sm" icon="trash-2" disabled>Delete character</x-button>
                    <x-button variant="secondary" size="sm" :href="route('account')">Back</x-button>
                </div>
            </form>
        @endif
    </x-panel>
@endsection
