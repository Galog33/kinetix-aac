@extends('layouts.app')

@section('title', 'Manage — '.$guild->name)

@php
    $levelBadge = [3 => ['gold', 'Leader'], 2 => ['info', 'Vice-leader'], 1 => ['neutral', 'Member']];
@endphp

@section('content')
    <x-panel :title="'Manage — '.$guild->name" icon="settings">
        <x-status />
        <x-back-link :href="route('guilds.show', $guild->name)" class="mb-3">Back to the Guild</x-back-link>
        <x-alert bag="member" class="mb-3" />

        <p class="mb-2 text-xs font-semibold">Members ({{ $members->count() }})</p>
        <div class="space-y-2">
            @foreach ($members as $m)
                <x-card compact class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold">
                                <x-character.link :name="$m->name" />
                                <x-online-dot :online="$m->online" class="ml-1" />
                                @unless ($m->editable)<span class="ml-1 font-normal text-muted">· {{ $m->rank }}@if ($m->nick && ! $m->own) ({{ $m->nick }})@endif</span>@endunless
                            </p>
                            <x-character.summary :vocation="$m->vocation_name" :level="$m->level" class="block text-[10px] text-muted" />
                        </div>
                        @if ($m->editable)
                            <form method="POST" action="{{ route('guilds.members.destroy', [$guild->name, $m->id]) }}" data-confirm="Expel {{ $m->name }} from the guild?">
                                @csrf @method('DELETE')
                                <x-button variant="danger" size="sm" icon="user-x">Expulsar</x-button>
                            </form>
                        @endif
                    </div>

                    @if ($m->editable || $m->own)
                        <form method="POST" action="{{ route('guilds.members.update', [$guild->name, $m->id]) }}" class="flex items-center gap-2">
                            @csrf @method('PUT')
                            @if ($m->editable)
                                <div class="min-w-0 flex-1"><x-form-select name="rank" :id="'rank-'.$m->id" :options="$m->rankOptions->all()" :selected="$m->rank_id" aria-label="Rank de {{ $m->name }}" /></div>
                            @endif
                            <div class="min-w-0 flex-1"><x-field name="nick" :id="'nick-'.$m->id" :value="$m->nick" maxlength="{{ $nickMax }}" placeholder="Title" aria-label="Title of {{ $m->name }}" /></div>
                            <x-button size="sm" icon="save">Save</x-button>
                        </form>
                    @endif
                </x-card>
            @endforeach
        </div>
        <p class="mt-2 text-[10px] text-muted">Changes in online characters are valid in their next login. The title of each character can also be changed by the owner on the guild page.</p>
    </x-panel>

    @if ($profileLocked)
        <x-alert type="warning" icon="lock" title="Profile locked by the staff">
            The description, the message of the day and the logo cannot be changed now.{{ $profile->locked_reason ? ' Reason: '.$profile->locked_reason : '' }}
            If you think it's a mistake, open a ticket on the stand.
        </x-alert>
    @endif

    @if ($canProfile)
        <x-panel title="Guild Profile" icon="image">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                <x-guild.logo :name="$guild->name" :src="$logo" size="gd-logo-lg" />
                <div class="min-w-0 flex-1 space-y-2">
                    <form method="POST" action="{{ route('guilds.logo.store', $guild->name) }}" enctype="multipart/form-data" class="flex flex-col gap-2 sm:flex-row sm:items-start">
                        @csrf
                        <x-file-input name="logo" class="min-w-0 flex-1" accept="image/png,image/jpeg,image/gif" :max-kb="$logoMaxKb" button="Choose image" icon="image" required aria-label="Logo file" :hint="'PNG, JPG or GIF up '.$logoMaxKb.' KB. Resized to 64×64 px (animated GIFs become static).'" />
                        <x-button size="sm" icon="upload">Send Logo</x-button>
                    </form>
                    @if ($logo)
                        <form method="POST" action="{{ route('guilds.logo.destroy', $guild->name) }}" data-confirm="Remove the logo and return to standard shield?">
                            @csrf @method('DELETE')
                            <x-button variant="secondary" size="sm" icon="trash-2">Remove Logo</x-button>
                        </form>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('guilds.profile.update', $guild->name) }}" class="mt-4 space-y-3 border-t border-line pt-4">
                @csrf @method('PUT')
                <x-field name="motd" label="Message of the day" :value="$guild->motd" maxlength="{{ $motdMax }}" mark="optional" hint="Short sentence shown in quotation marks at the top of the guild page." />
                <x-textarea name="description" label="Description" :value="$profile->description" rows="6" maxlength="{{ $descriptionMax }}" mark="optional" :hint="'Until '.$descriptionMax.' characters. Appears on the guild page and, summarized, on the guild list.'" />
                <div class="flex justify-end"><x-button size="sm" icon="save">Save Profile</x-button></div>
            </form>
        </x-panel>
    @endif

    @if ($canRanks)
        <x-panel title="Ranks" icon="list-ordered">
            <x-alert bag="ranks" class="mb-3" />

            <form method="POST" action="{{ route('guilds.ranks.update', $guild->name) }}" id="ranks-form">
                @csrf @method('PUT')
                <x-table>
                    <thead><tr><th>Name</th><th>Power</th><th class="text-center">Members</th><th class="text-right">Actions</th></tr></thead>
                    <tbody>
                        @foreach ($ranks as $rank)
                            <tr>
                                <td><x-field :name="'names['.$rank->id.']'" :id="'rank-name-'.$rank->id" :value="$rank->name" maxlength="{{ $rankNameMax }}" required aria-label="Name of rank {{ $rank->name }}" /></td>
                                <td><x-badge :variant="$levelBadge[$rank->level][0]" soft>{{ $levelBadge[$rank->level][1] }}</x-badge></td>
                                <td class="text-center">{{ $rank->members }}</td>
                                <td class="text-right">
                                    @if (! $rank->original && $rank->members === 0)
                                        <x-button variant="danger" size="sm" icon="trash-2" form="rank-delete-{{ $rank->id }}">Apagar</x-button>
                                    @elseif (! $rank->original)
                                        <span class="text-[10px] text-muted">You have members.</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
                <div class="mt-3 flex justify-end"><x-button size="sm" icon="save">Save Names</x-button></div>
            </form>
            @foreach ($ranks->where('original', false) as $rank)
                <form method="POST" action="{{ route('guilds.ranks.destroy', [$guild->name, $rank->id]) }}" id="rank-delete-{{ $rank->id }}" data-confirm="Apagar o rank {{ $rank->name }}?">@csrf @method('DELETE')</form>
            @endforeach

            <x-card class="mt-4">
                <p class="mb-2 text-xs font-semibold">New rank ({{ $ranks->count() }}/{{ $maxRanks }})</p>
                <form method="POST" action="{{ route('guilds.ranks.store', $guild->name) }}" class="grid grid-cols-1 sm:grid-cols-[1fr_12rem_auto] gap-3 sm:items-end">
                    @csrf
                    <x-field name="rank_name" label="Name" maxlength="{{ $rankNameMax }}" required />
                    <x-form-select name="rank_level" label="Power" :options="[2 => 'Vice-leader', 1 => 'Member']" :selected="1" />
                    <x-button icon="plus" :disabled="$ranks->count() >= $maxRanks">Create Rank</x-button>
                </form>
            </x-card>
            <p class="mt-2 text-[10px] text-muted">Vice-leaders invite, accept applications and manage members. The original 3 rank cannot be deleted. The game shows new names after all members leave the game.</p>
        </x-panel>
    @endif

    @if ($canLeadership)
        <x-panel title="Leadership" icon="crown">
            <x-alert bag="leadership" class="mb-3" />

            <x-card title="Passing leadership">
                @if (empty($heirs))
                    <p class="text-xs text-muted">The leadership only passes to a vice-leader. Promote a member to vice on the list of members above.</p>
                @else
                    <form method="POST" action="{{ route('guilds.leader.transfer', $guild->name) }}" class="space-y-3" data-confirm="You become vice-leader and only the new leader can return it.">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-form-select name="player" label="New Leader" icon="crown" :options="$heirs" />
                            <x-field name="password" id="leader-password" type="password" label="Account password" icon="lock" autocomplete="current-password" required />
                        </div>
                        <div class="flex justify-end"><x-button icon="crown">Pass Leadership</x-button></div>
                    </form>
                @endif
            </x-card>

            <x-card title="Dissolve guild" class="mt-3">
                <form method="POST" action="{{ route('guilds.destroy', $guild->name) }}" class="space-y-3" data-confirm="Dissolve {{ $guild->name }}? Everyone leaves the guild and this cannot be undone." data-confirm-type="{{ $guild->name }}">
                    @csrf
                    @method('DELETE')
                    <x-alert type="warning">
                        The guild is erased for good: all members leave and rank and invitations disappear.
                        @if ($balance > 0)The guild bank balance (<x-gold :value="$balance" />) will be lost.@endif
                        You can't dissolve with active war or pending war invitation or online members.
                    </x-alert>
                    <x-field name="password" id="dissolve-password" type="password" label="Account password" icon="lock" autocomplete="current-password" required />
                    <div class="flex justify-end"><x-button variant="danger" icon="trash-2">Dissolve Guild</x-button></div>
                </form>
            </x-card>
        </x-panel>
    @endif
@endsection
