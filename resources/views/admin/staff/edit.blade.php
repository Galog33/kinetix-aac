@extends('layouts.admin')

@section('title', 'Edit job')

@section('header')
    <x-admin.page-header :title="$accountName" :crumbs="['Sistema' => null, 'Equipe' => route('admin.staff')]">
        <x-slot:badges><x-badge variant="gold" soft>{{ $member->role->label() }}</x-badge></x-slot:badges>
        <x-slot:meta>
            <x-admin.meta icon="globe">Worlds: {{ $member->worldsLabel() }}</x-admin.meta>
            <x-admin.meta icon="calendar">On the staff since <x-date :value="$member->created_at" format="date" />@if ($addedBy), por {{ $addedBy }}@endif</x-admin.meta>
            <x-admin.meta :icon="$twoFactor ? 'shield-check' : 'shield-off'">2-step verification: <strong>{{ $twoFactor ? ($twoFactor === 'app' ? 'app' : 'e-mail') : 'desligada' }}</strong></x-admin.meta>
            <x-admin.meta icon="activity"><strong>{{ $actions30 }}</strong> {{ $actions30 === 1 ? 'action' : 'actions' }} in 30 days</x-admin.meta>
        </x-slot:meta>
        <x-slot:actions>
            @can('players.view')
                <x-button variant="secondary" size="sm" icon="user" :href="route('admin.players.show', $member->account_id)">Account sheet</x-button>
            @endcan
            @can('audit.view')
                <x-button variant="secondary" size="sm" icon="scroll-text" :href="route('admin.audit', ['actor' => $member->account_id])">All actions</x-button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-admin.card title="Cargo" icon="shield-user">
            <form method="POST" action="{{ route('admin.staff.update', $member) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <x-admin.staff-role-fields :roles="$roles" :worlds="$worlds" :multi-world="$multiWorld" :role="$member->role->value" :member-worlds="$member->worlds" />
                <x-button variant="success" icon="save">Save post</x-button>
            </form>
            @if ($member->permissions)
                <x-slot:footer><p class="text-[11px] text-muted">Changing the post erases this person's adjusted permissions.</p></x-slot:footer>
            @endif
        </x-admin.card>

        <x-admin.card title="Remove from the staff" icon="user-minus">
            <form method="POST" action="{{ route('admin.staff.destroy', $member) }}" class="space-y-3"
                data-confirm="Retirar {{ $accountName }} da equipe? A conta perde o acesso ao painel na hora.">
                @csrf
                @method('DELETE')
                <p class="text-xs">A conta continua existindo e jogando normalmente; ela só perde o acesso ao painel.</p>
                <x-field name="reason" id="revoke-reason" label="Reason" maxlength="255" mark="optional" hint="Fica no log de auditoria." />
                <x-button variant="danger" icon="user-minus">Remove from the staff</x-button>
            </form>
        </x-admin.card>
    </div>

    <x-admin.card title="Permissions of this person" icon="key-round">
        @if ($isAdmin)
            <p class="text-xs">Administrators can do anything on the panel, to limit this person, change her position.</p>
        @else
            <form method="POST" action="{{ route('admin.staff.permissions', $member) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="current_role" value="{{ $member->role->value }}">
                <p class="text-xs text-muted">Mark what {{ $accountName }} You can do it. {{ $member->role->label() }} sets the starting point, and what you change is only worth to this person.</p>
                <x-alert error="permissions" />
                <x-form.error name="current_role" />
                <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                    @foreach ($permissions as $permission)
                        <x-checkbox name="permissions[]" :value="$permission['value']" :hint="$permission['requires'] ? 'You need to: '.$permission['requires'] : null"
                            :checked="old('current_role') !== null ? in_array($permission['value'], (array) old('permissions'), true) : $permission['granted']">
                            {{ $permission['label'] }}
                            @if ($permission['granted'] && ! $permission['byRole'])<x-badge variant="success" soft>Other than the post</x-badge>
                            @elseif (! $permission['granted'] && $permission['byRole'])<x-badge variant="danger" soft>Tirada</x-badge>@endif
                        </x-checkbox>
                    @endforeach
                </div>
                <x-field name="reason" id="permissions-reason" label="Reason" maxlength="255" mark="optional" hint="Fica no log de auditoria." />
                <x-button variant="success" icon="save">Save permissions</x-button>
            </form>
        @endif
    </x-admin.card>

    <x-admin.card title="Last actions in the panel" icon="activity" flush>
        <x-admin.audit-table :logs="$recent" />
    </x-admin.card>

    @if ($history->isNotEmpty())
        <x-admin.card title="Job history" icon="history" flush>
            <x-admin.audit-table :logs="$history" />
        </x-admin.card>
    @endif
@endsection
