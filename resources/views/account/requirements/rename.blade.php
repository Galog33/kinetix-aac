@extends('layouts.app')

@section('title', 'Change Character Name')

@section('content')
    <x-panel title="Change Character Name" icon="pencil-line">
        <x-back-link :href="route('account.requirements')" class="mb-3">Back to Pendencies</x-back-link>

        <x-alert type="info" class="mb-3">
            <p class="whitespace-pre-line">{{ $requirement->message }}</p>
            <p class="mt-1 text-[11px]">Get out of the game with the character before you switch.</p>
        </x-alert>

        <form method="POST" action="{{ route('account.requirements.rename.update', $requirement) }}" class="space-y-3">
            @csrf
            <x-table variant="info">
                <tbody>
                    <tr><th>Current name</th><td class="font-semibold">{{ $requirement->player_name }}</td></tr>
                    <tr>
                        <th><label for="name">New Name</label></th>
                        <td>
                            <x-field name="name" required maxlength="29" autocomplete="off" autofocus class="max-w-xs"
                                hint="From 2 to 29 letters, up to 3 words, each starting with capital." />
                        </td>
                    </tr>
                </tbody>
            </x-table>
            <div class="flex gap-2 border-t border-line pt-3">
                <x-button size="sm" variant="secondary" :href="route('account.requirements')">Cancel</x-button>
                <x-button size="sm" icon="check" data-confirm="This exchange can't be undone around here.">Change Name</x-button>
            </div>
        </form>
    </x-panel>
@endsection
