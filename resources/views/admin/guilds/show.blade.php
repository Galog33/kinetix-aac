@extends('layouts.admin')

@section('title', $guild->name)

@section('header')
    <x-admin.page-header :title="$guild->name" :crumbs="['Jogadores' => null, 'Guildas' => route('admin.guilds')]"
        :description="App\Support\DisplayNumber::format($guild->members).' member(s) · leader '.($guild->leader_name ?? '—')" />
@endsection

@section('content')
    <x-alert error="guild" />

    @if ($guild->locked_at)
        <x-alert type="warning" icon="lock" title="Profile locked by the staff">
            Since <x-date :value="$guild->locked_at" />. The leader and vice-leader cannot change the description, message of the day or logo.{{ $guild->locked_reason ? ' Reason: '.$guild->locked_reason : '' }}
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-[3fr_2fr]">
        <x-admin.card title="Perfil" icon="file-text">
            <div class="space-y-4">
                <div class="flex items-start gap-3">
                    <x-guild.logo :name="$guild->name" :src="$guild->logo" size="gd-logo-lg" />
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-semibold uppercase text-muted">Logo</p>
                        <p class="text-xs">{{ $guild->logo ? 'Sent by guild.' : 'Standard shield (without soon).' }}</p>
                        @if ($canModerate && $guild->logo)
                            <x-disclosure title="Remove Soon" class="mt-1">
                                <form method="POST" action="{{ route('admin.guilds.logo.remove', $guild->id) }}" class="space-y-2" data-confirm="Remove the logo from this guild?">
                                    @csrf
                                    <x-field name="reason" id="reason-logo" label="Reason" mark="required" minlength="5" maxlength="255" required placeholder="Ex.: Offensive image" />
                                    <x-button variant="danger" size="sm" icon="image-off">Remove Soon</x-button>
                                </form>
                            </x-disclosure>
                        @endif
                    </div>
                </div>

                @foreach (['motd' => ['Message of the day', trim((string) $guild->motd)], 'description' => ['Description', (string) $guild->description]] as $field => [$label, $text])
                    <div>
                        <p class="text-[11px] font-semibold uppercase text-muted">{{ $label }}</p>
                        @if ($text !== '')
                            <p class="whitespace-pre-line break-words text-xs">{{ $text }}</p>
                            @if ($canModerate)
                                <x-disclosure :title="'Apagar '.mb_strtolower($label)" class="mt-1">
                                    <form method="POST" action="{{ route('admin.guilds.clear', [$guild->id, $field]) }}" class="space-y-2" data-confirm="Clear {{ mb_strtolower($label) }} from this guild?">
                                        @csrf
                                        <x-field name="reason" :id="'reason-'.$field" label="Reason" mark="required" minlength="5" maxlength="255" required placeholder="E.g. Offense to another player" />
                                        <x-button variant="danger" size="sm" icon="eraser">Apagar</x-button>
                                    </form>
                                </x-disclosure>
                            @endif
                        @else
                            <p class="text-xs text-muted">Empty.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-admin.card>

        <div class="space-y-3">
            <x-admin.card title="Guild" icon="shield" flush>
                <x-table variant="info">
                    <tr><th>Leader</th><td>
                        @if ($guild->leader_name)
                            <a href="{{ route('admin.players.show', $guild->leader_account) }}" class="rt-link">{{ $guild->leader_name }}</a>
                        @else
                            —
                        @endif
                    </td></tr>
                    <tr><th>Members</th><td><x-number :value="$guild->members" /></td></tr>
                    <tr><th>Fundada</th><td><x-date :value="(int) $guild->creationdata" format="date" empty="—" /></td></tr>
                    <tr><th>Guildhall</th><td>
                        @if ($hall)
                            <a href="{{ route('admin.houses.show', $hall->id) }}" class="rt-link">{{ $hall->name }}</a>
                        @else
                            —
                        @endif
                    </td></tr>
                    <tr><th>Public Page</th><td><a href="{{ route('guilds.show', $guild->name) }}" class="rt-link" target="_blank" rel="noopener">Open on site</a></td></tr>
                </x-table>
            </x-admin.card>

            @if ($canModerate)
                <x-admin.card title="Moderar" icon="shield-alert">
                    <div class="space-y-3">
                        @if ($guild->locked_at)
                            <form method="POST" action="{{ route('admin.guilds.lock', $guild->id) }}" data-confirm="Leader and vice president will be able to edit again.">
                                @csrf
                                <x-button variant="secondary" size="sm" icon="lock-open" block>Liberar perfil</x-button>
                            </form>
                        @else
                            <x-disclosure title="Lock profile" summary="Prevents the leader and vice-leader from changing the description, message and logo.">
                                <form method="POST" action="{{ route('admin.guilds.lock', $guild->id) }}" class="space-y-2">
                                    @csrf
                                    <x-field name="reason" id="reason-lock" label="Reason" mark="required" minlength="5" maxlength="255" required placeholder="Show yourself to the leader" />
                                    <x-button variant="secondary" size="sm" icon="lock">Travar</x-button>
                                </form>
                            </x-disclosure>
                        @endif

                        @if ($canBan)
                            <x-disclosure title="Rename guild" summary="Follows the naming rules and forbidden-name list." :open="$errors->has('name')">
                                <form method="POST" action="{{ route('admin.guilds.rename', $guild->id) }}" class="space-y-2" data-confirm="Change the name of this guild?">
                                    @csrf
                                    <x-field name="name" label="New Name" mark="required" maxlength="29" required :value="old('name')" />
                                    <x-field name="reason" id="reason-rename" label="Reason" mark="required" minlength="5" maxlength="255" required />
                                    <x-button size="sm" icon="pencil">Renomear</x-button>
                                </form>
                            </x-disclosure>
                            <x-disclosure title="Dissolve guild" summary="Removes members, ranks, invitations, profile and logo. This cannot be undone.">
                                <form method="POST" action="{{ route('admin.guilds.dissolve', $guild->id) }}" class="space-y-2"
                                    data-confirm="Dissolve {{ $guild->name }}? All {{ $guild->members }} members leave and the profile is deleted." data-confirm-type="{{ $guild->name }}" data-confirm-variant="danger">
                                    @csrf
                                    <x-field name="reason" id="reason-dissolve" label="Reason" mark="required" minlength="5" maxlength="255" required />
                                    <x-button variant="danger" size="sm" icon="trash-2">Dissolver</x-button>
                                </form>
                            </x-disclosure>
                        @endif
                    </div>
                </x-admin.card>
            @endif
        </div>
    </div>

    <x-admin.card :title="'Members ('.$members->count().')'" icon="users" flush>
        @if ($members->isEmpty())
            <x-admin.empty icon="users">No members.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Character</th><th>Rank</th><th>Level</th><th>Online</th></tr></thead>
                <tbody>
                    @foreach ($members as $member)
                        <tr>
                            <td><a href="{{ route('admin.players.show', $member->account_id) }}" class="rt-link">{{ $member->name }}</a>@if ($member->nick)<span class="text-[11px] text-muted"> ({{ $member->nick }})</span>@endif</td>
                            <td>{{ $member->rank }}</td>
                            <td><x-number :value="$member->level" /></td>
                            <td><x-online-dot :online="$member->online" show-offline /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
        <x-admin.card title="guild log" icon="scroll-text" flush>
            @if ($events->isEmpty())
                <x-admin.empty icon="scroll-text">Nothing registered on the site.</x-admin.empty>
            @else
                <x-timeline>
                    @foreach ($events as $event)
                        <x-timeline.item :title="$event->text()" :icon="$event->icon()" :variant="$event->type === 'moderated' ? 'warning' : 'neutral'" :date="$event->created_at" />
                    @endforeach
                </x-timeline>
            @endif
        </x-admin.card>

        <x-admin.card title="Staff actions" icon="history" flush>
            @if ($staffLog->isEmpty())
                <x-admin.empty icon="history">No staff action in this guild.</x-admin.empty>
            @else
                <x-timeline>
                    @foreach ($staffLog as $log)
                        <x-timeline.item :title="$log->actionLabel()" icon="shield-alert" :variant="$log->isSensitive() ? 'warning' : 'neutral'" :date="$log->created_at" :by="$log->actor?->name">
                            @if ($log->reason)<p>{{ $log->reason }}</p>@endif
                            @foreach ($log->details() as $label => $value)
                                <p class="text-[11px] text-muted">{{ $label }}: {{ $value }}</p>
                            @endforeach
                        </x-timeline.item>
                    @endforeach
                </x-timeline>
            @endif
        </x-admin.card>
    </div>
@endsection
