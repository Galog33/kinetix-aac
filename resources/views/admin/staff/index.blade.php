@extends('layouts.admin')

@section('title', __('Equipe'))

@section('header')
    <x-admin.page-header title="{{ __('Equipe') }}" :crumbs="[__('Sistema') => null]" description="{{ __('Quem tem acesso ao painel e o que cada cargo pode fazer.') }}">
        <x-slot:actions>
            @can('audit.view')
                <x-button variant="secondary" size="sm" icon="scroll-text" :href="route('admin.audit')">{{ __('Log de auditoria') }}</x-button>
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
        <x-admin.kpi label="{{ __('Membros') }}" icon="users" :hint="$stats['admins'].' '.($stats['admins'] === 1 ? __('administrador') : __('administradores'))">{{ $stats['members'] }}</x-admin.kpi>
        <x-admin.kpi label="{{ __('Ações em 30 dias') }}" icon="activity" hint="{{ __('Tudo o que a equipe fez no painel') }}"><x-number :value="$stats['actions30']" /></x-admin.kpi>
        <x-admin.kpi label="{{ __('Sem verificação em 2 etapas') }}" icon="shield-alert" :alert="$requireTwoFactor && $stats['withoutTwoFactor'] > 0"
            :hint="$requireTwoFactor ? __('Não conseguem entrar no painel') : __('Exigência de 2FA desligada neste ambiente')">{{ $stats['withoutTwoFactor'] }}</x-admin.kpi>
        <x-admin.kpi :label="__('Inativos')" icon="moon" :alert="$stats['inactive'] > 0" :hint="__('Nenhuma ação há :days+ dias', ['days' => $inactiveDays])">{{ $stats['inactive'] }}</x-admin.kpi>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="{{ __('Membros') }}" icon="shield-user" flush>
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>{{ __('Conta') }}</th>
                        <th>{{ __('Cargo') }}</th>
                        @if ($multiWorld)<th>{{ __('Mundos') }}</th>@endif
                        <th>{{ __('Atividade') }}</th>
                        <th>2FA</th>
                        <th>{{ __('Desde') }}</th>
                        <th class="text-right">{{ __('Ações') }}</th>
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
                                        @if ($member->account_id === $selfId)<x-badge variant="info" soft class="ml-1">{{ __('Você') }}</x-badge>@endif
                                        @if ($member->added_by)<span class="block text-[10px] text-muted">{{ __('Adicionado por') }} {{ $accounts[$member->added_by] ?? '#'.$member->added_by }}</span>@endif
                                    </div>
                                </div>
                            </td>
                            <td><x-badge :variant="$member->role->value === 'admin' ? 'gold' : 'neutral'" soft>{{ $member->role->label() }}</x-badge>
                                @if ($member->permissions && $member->role->value !== 'admin')<span class="block text-[10px] text-muted">{{ __('Permissões ajustadas') }}</span>@endif
                            </td>
                            @if ($multiWorld)<td>{{ $member->worldsLabel() }}</td>@endif
                            <td class="whitespace-nowrap">
                                @if ($act['last'])
                                    <span title="{{ $act['last']->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}"><x-date :value="$act['last']" format="relative" /></span>
                                @else
                                    <span class="text-muted">{{ __('Nunca') }}</span>
                                @endif
                                @if ($act['inactive'])<x-badge variant="warning" soft class="ml-1">{{ __('Inativo') }}</x-badge>@endif
                                <span class="block text-[10px] text-muted">
                                    @can('audit.view')
                                        <a href="{{ route('admin.audit', ['actor' => $member->account_id]) }}" class="rt-link">{{ $act['actions30'] }} {{ $act['actions30'] === 1 ? __('ação') : __('ações') }} {{ __('em 30 dias') }}</a>
                                    @else
                                        {{ $act['actions30'] }} {{ $act['actions30'] === 1 ? __('ação') : __('ações') }} {{ __('em 30 dias') }}
                                    @endcan
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($act['twoFactor'])
                                    <x-badge variant="success" soft icon="shield-check">{{ $act['twoFactor'] === 'app' ? 'App' : 'E-mail' }}</x-badge>
                                @else
                                    <x-badge variant="danger" soft icon="shield-off">{{ __('Desligada') }}</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap"><x-date :value="$member->created_at" format="date" /></td>
                            <td class="whitespace-nowrap text-right">
                                @if ($member->account_id !== $selfId)
                                    <x-button size="sm" :href="route('admin.staff.edit', $member)" icon="pencil">{{ __('Editar') }}</x-button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>

        <x-admin.card title="{{ __('Adicionar à equipe') }}" icon="user-plus" class="self-start">
            <form method="POST" action="{{ route('admin.staff.store') }}" class="space-y-3">
                @csrf
                <x-field name="account" label="{{ __('Conta') }}" icon="user" maxlength="255" mark="required" required
                    hint="{{ __('Número, nome ou e-mail exatos da conta.') }}" />
                <x-admin.staff-role-fields :roles="$roles" :worlds="$worlds" :multi-world="$multiWorld" />
                <x-button variant="success" icon="user-plus" block>{{ __('Adicionar') }}</x-button>
            </form>
            @if ($requireTwoFactor)
                <x-slot:footer><p class="text-[11px] text-muted">{{ __('A conta só consegue entrar no painel depois de ligar a verificação em duas etapas.') }}</p></x-slot:footer>
            @endif
        </x-admin.card>
    </div>

    <x-admin.card title="{{ __('Últimas mudanças na equipe') }}" icon="history" flush>
        <x-admin.audit-table :logs="$changes" />
    </x-admin.card>

    <x-admin.card title="{{ __('O que cada cargo pode fazer') }}" icon="list-checks" flush>
        <x-table scroll class="min-w-max">
            <thead>
                <tr>
                    <th>{{ __('Permissão') }}</th>
                    @foreach ($roles as $label)<th class="text-center">{{ $label }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($matrix as $row)
                    <tr>
                        <td>
                            {{ $row['label'] }}
                            @if ($row['worldScoped'] && $multiWorld)<span class="text-[10px] text-muted">{{ __('(por mundo)') }}</span>@endif
                        </td>
                        @foreach ($row['grants'] as $granted)
                            <td class="text-center">
                                @if ($granted)
                                    <x-icon name="check" class="mx-auto h-3.5 w-3.5 text-success" aria-label="{{ __('Sim') }}" />
                                @else
                                    <span class="text-muted" aria-label="{{ __('Não') }}">—</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <x-slot:footer><p class="mr-auto text-[11px] text-muted">{{ __('O cargo do site é separado do cargo dos personagens no jogo: ser GM no jogo não dá acesso ao painel. Para liberar ou tirar algo de uma pessoa só, use Editar na lista de membros.') }}</p></x-slot:footer>
    </x-admin.card>
@endsection
