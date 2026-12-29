@extends('layouts.admin')

@section('title', 'Team')

@section('header')
    <x-admin.page-header title="Team" :crumbs="['Sistema' => null]" description="Who has access to the panel and what each position can do.">
        <x-slot:actions>
            @can('audit.view')
                <x-button variant="secondary" size="sm" icon="scroll-text" :href="route('admin.audit')">Log de auditoria</x-button>
            @endcan
        </x-slot:actions>
        <x-slot:meta>
            @foreach ($stats['byRole'] as $label => $total)
                <x-admin.meta icon="shield-user">{{ $label }}: <strong>{{ $total }}</strong></x-admin.meta>
            @endforeach
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Members" icon="users" :hint="$stats['admins'].' '.($stats['admins'] === 1 ? 'administrador' : 'administradores')">{{ $stats['members'] }}</x-admin.kpi>
        <x-admin.kpi label="Actions in 30 days" icon="activity" hint="Everything the staff did on the panel"><x-number :value="$stats['actions30']" /></x-admin.kpi>
        <x-admin.kpi label="No 2-step check" icon="shield-alert" :alert="$requireTwoFactor && $stats['withoutTwoFactor'] > 0"
            :hint="$requireTwoFactor ? 'They can\'t get into the panel.' : 'Requirement of 2FA turned off in this environment'">{{ $stats['withoutTwoFactor'] }}</x-admin.kpi>
        <x-admin.kpi label="Inativos" icon="moon" :alert="$stats['inactive'] > 0" :hint="'No action there is '.$inactiveDays.'+ days'">{{ $stats['inactive'] }}</x-admin.kpi>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="Members" icon="shield-user" flush>
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th>Cargo</th>
                        @if ($multiWorld)<th>Worlds</th>@endif
                        <th>Atividade</th>
                        <th>2FA</th>
                        <th>Since</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($members as $member)
                        @php($act = $activity[$member->account_id])
                        <tr @class(['rt-admin-row-alert' => $requireTwoFactor && ! $act['twoFactor']])>
                            <td>
                                <div class="flex items-center gap-2">
                                    <x-avatar :name="$accounts[$member->account_id] ?? null" size="sm" />
                                    <div>
                                        @can('players.view')
                                            <a href="{{ route('admin.players.show', $member->account_id) }}" class="rt-link font-semibold">{{ $accounts[$member->account_id] ?? '#'.$member->account_id }}</a>
                                        @else
                                            <span class="font-semibold">{{ $accounts[$member->account_id] ?? '#'.$member->account_id }}</span>
                                        @endcan
                                        @if ($member->account_id === $selfId)<x-badge variant="info" soft class="ml-1">You</x-badge>@endif
                                        @if ($member->added_by)<span class="block text-[10px] text-muted">Adicionado por {{ $accounts[$member->added_by] ?? '#'.$member->added_by }}</span>@endif
                                    </div>
                                </div>
                            </td>
                            <td><x-badge :variant="$member->role->value === 'admin' ? 'gold' : 'neutral'" soft>{{ $member->role->label() }}</x-badge>
                                @if ($member->permissions && $member->role->value !== 'admin')<span class="block text-[10px] text-muted">Permits adjusted</span>@endif
                            </td>
                            @if ($multiWorld)<td>{{ $member->worldsLabel() }}</td>@endif
                            <td class="whitespace-nowrap">
                                @if ($act['last'])
                                    <span title="{{ $act['last']->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}"><x-date :value="$act['last']" format="relative" /></span>
                                @else
                                    <span class="text-muted">Nunca</span>
                                @endif
                                @if ($act['inactive'])<x-badge variant="warning" soft class="ml-1">Inactive</x-badge>@endif
                                <span class="block text-[10px] text-muted">
                                    @can('audit.view')
                                        <a href="{{ route('admin.audit', ['actor' => $member->account_id]) }}" class="rt-link">{{ $act['actions30'] }} {{ $act['actions30'] === 1 ? 'action' : 'actions' }} in 30 days</a>
                                    @else
                                        {{ $act['actions30'] }} {{ $act['actions30'] === 1 ? 'action' : 'actions' }} in 30 days
                                    @endcan
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($act['twoFactor'])
                                    <x-badge variant="success" soft icon="shield-check">{{ $act['twoFactor'] === 'app' ? 'App' : 'E-mail' }}</x-badge>
                                @else
                                    <x-badge variant="danger" soft icon="shield-off">Desligada</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap"><x-date :value="$member->created_at" format="date" /></td>
                            <td class="whitespace-nowrap text-right">
                                @if ($member->account_id !== $selfId)
                                    <x-button size="sm" :href="route('admin.staff.edit', $member)" icon="pencil">Edit</x-button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>

        <x-admin.card title="Add to staff" icon="user-plus" class="self-start">
            <form method="POST" action="{{ route('admin.staff.store') }}" class="space-y-3">
                @csrf
                <x-field name="account" label="Account" icon="user" maxlength="255" mark="required" required
                    hint="Exact account number, name, or email address." />
                <x-admin.staff-role-fields :roles="$roles" :worlds="$worlds" :multi-world="$multiWorld" />
                <x-button variant="success" icon="user-plus" block>Add</x-button>
            </form>
            @if ($requireTwoFactor)
                <x-slot:footer><p class="text-[11px] text-muted">The account can only enter the panel after connecting the check in two steps.</p></x-slot:footer>
            @endif
        </x-admin.card>
    </div>

    <x-admin.card title="Last changes in the staff" icon="history" flush>
        <x-admin.audit-table :logs="$changes" />
    </x-admin.card>

    <x-admin.card title="What can each post do?" icon="list-checks" flush>
        <x-table scroll class="min-w-max">
            <thead>
                <tr>
                    <th>Permission</th>
                    @foreach ($roles as $label)<th class="text-center">{{ $label }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($matrix as $row)
                    <tr>
                        <td>
                            {{ $row['label'] }}
                            @if ($row['worldScoped'] && $multiWorld)<span class="text-[10px] text-muted">(by world)</span>@endif
                        </td>
                        @foreach ($row['grants'] as $granted)
                            <td class="text-center">
                                @if ($granted)
                                    <x-icon name="check" class="mx-auto h-3.5 w-3.5 text-success" aria-label="Yes" />
                                @else
                                    <span class="text-muted" aria-label="No">—</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <x-slot:footer><p class="mr-auto text-[11px] text-muted">The position of the site is separated from the role of the characters in the game: being GM in the game does not give access to the panel. To release or take something from one person, use Edit in the membership list.</p></x-slot:footer>
    </x-admin.card>
@endsection
