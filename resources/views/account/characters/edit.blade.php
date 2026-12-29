@extends('layouts.app')

@section('title', 'Edit Character')

@section('content')
    <x-panel title="Edit Character Info" icon="user">
        <x-status />
        <x-back-link :href="route('account')" class="mb-3">Back to Account</x-back-link>
        <x-alert type="info" class="mb-3">Here you can view and edit your character information. If you do not want to fill in a field, just leave it blank.</x-alert>

        <form method="POST" action="{{ route('account.characters.update', $character->id) }}">
            @csrf
            @method('PUT')
            <x-table variant="info">
                <tbody>
                    <tr><th class="w-40">Name:</th><td class="font-semibold">{{ $character->name }}</td></tr>
                    <tr><th>Hide Account:</th><td><x-checkbox name="hide_account" unchecked="0" :checked="old('hide_account', $option?->hide_account)">check to hide information from your account</x-checkbox></td></tr>
                    <tr><th>Hide to Client:</th><td><x-checkbox name="hidden" unchecked="0" :checked="old('hidden', $option?->hidden)" hint='Add to the client list when "Show Hidden Characters" is unchecked.'>check to hide this character</x-checkbox></td></tr>
                    <tr>
                        <th class="align-top">Comment:</th>
                        <td><x-textarea name="comment" :value="$character->comment" maxlength="255" rows="6" placeholder="Write a comment about your character..." hint="[tamanho máx.: 255 caracteres, 50 linhas (ENTERs)]" /></td>
                    </tr>
                </tbody>
            </x-table>
            <div class="mt-3 flex gap-2 border-t border-line pt-3">
                <x-button size="sm">Send</x-button>
                <x-button size="sm" variant="secondary" :href="route('account')">Back</x-button>
            </div>
        </form>
    </x-panel>

    <x-panel title="Show Character Achievements" icon="trophy">
        <x-alert type="info" class="mb-3">Here you can select up {{ $maxAchievements }} achievements obtained to display on your character's page. Simply mark the box next to the achievements you want to show. You can also select achievements you have completed with other characters in this account.</x-alert>

        <form method="POST" action="{{ route('account.characters.achievements', $character->id) }}" data-max-checked="{{ $maxAchievements }}">
            @csrf
            @method('PUT')
            @php $selected = old('displayed_achievements', $option?->displayed_achievements ?? []); @endphp
            <p class="mb-3 text-xs"><strong data-checked-count>{{ count($selected) }}</strong>/{{ $maxAchievements }} selected</p>
            <x-form.error name="displayed_achievements" />
            <div class="space-y-4">
                @forelse ($achievementGroups as $grade => $items)
                    <x-account.achievement-group :grade="$grade" :items="$items" :selected="$selected" />
                @empty
                    <p class="text-xs text-muted">Could not read server achievements.</p>
                @endforelse
            </div>
            <div class="mt-4 border-t border-line pt-3">
                <x-button size="sm">Save Changes</x-button>
            </div>
        </form>
    </x-panel>

@endsection
