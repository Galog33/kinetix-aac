@extends('layouts.admin')

@section('title', __('Parceiros Twitch'))

@php
    $tz = config('app.timezone');
@endphp

@section('header')
    <x-admin.page-header :title="__('Parceiros Twitch')" :crumbs="[__('Suporte') => null]" description="{{ __('Streamers que pediram para entrar no programa de parceiros. A mensagem aparece para o streamer na conta dele.') }}">
        <x-slot:meta>
            <x-admin.meta :icon="$open ? 'door-open' : 'door-closed'">{{ __('Inscrições') }} {{ $open ? __('abertas') : __('fechadas') }} {{ __('no site') }}</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="{{ __('Em análise') }}" icon="hourglass" :href="route('admin.partners')" :alert="($stats['oldestDays'] ?? 0) >= 7"
            :hint="$stats['oldestDays'] === null ? __('Ninguém esperando') : ($stats['oldestDays'] === 1 ? __('A mais antiga espera há :days dia', ['days' => $stats['oldestDays']]) : __('A mais antiga espera há :days dias', ['days' => $stats['oldestDays']]))">{{ $stats['pending'] }}</x-admin.kpi>
        <x-admin.kpi :label="__('Parceiros')" icon="twitch" :href="route('admin.partners', ['status' => 'approved'])" hint="{{ __('Canais no programa agora') }}">{{ $stats['partners'] }}</x-admin.kpi>
        <x-admin.kpi label="{{ __('Aprovados em 30 dias') }}" icon="user-check" hint="{{ __('Novos parceiros no período') }}">{{ $stats['approved30'] }}</x-admin.kpi>
        <x-admin.kpi label="{{ __('Taxa de aprovação') }}" icon="percent" hint="{{ __('Das inscrições já decididas') }}">{{ $stats['approvalRate'] === null ? '—' : $stats['approvalRate'].'%' }}</x-admin.kpi>
    </div>

    <datalist id="partner-notes">
        @foreach ($notes as $note)<option value="{{ $note }}"></option>@endforeach
    </datalist>

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.partners', array_filter(['status' => $key, 'search' => $search]))" :active="$status === $key" :count="$counts[$key] ?? 0" :alert="$key === 'pending'">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <x-search-bar :action="route('admin.partners')" :value="$search" placeholder="{{ __('Canal ou nome da conta') }}" :keep="['status' => $status]" />
        </x-slot:actions>

        @if ($applications->isEmpty())
            <x-admin.empty icon="twitch">{{ $search !== '' ? __('Nenhuma inscrição encontrada.') : ($status === 'pending' ? __('Nenhuma inscrição esperando avaliação.') : __('Nenhuma inscrição nesta situação.')) }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>{{ __('Canal') }}</th>
                        <th>{{ __('Conta') }}</th>
                        <th>{{ $status === 'pending' ? __('Enviada') : __('Decisão') }}</th>
                        <th>{{ $status === 'pending' ? __('Decidir') : ($status === 'approved' ? __('Encerrar parceria') : __('Rever')) }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($applications as $app)
                        @php
                            $account = $accounts[$app->account_id] ?? null;
                            $main = $mains[$app->account_id] ?? null;
                            $refused = $rejections[$app->account_id] ?? 0;
                        @endphp
                        <tr>
                            <td class="align-top">
                                <a href="https://twitch.tv/{{ $app->channel }}" target="_blank" rel="noopener" class="rt-link font-semibold">{{ $app->channel }} <x-icon name="external-link" class="inline h-3 w-3" /></a>
                                <span class="block text-[10px] text-muted">
                                    {{ isset($linkedAt[$app->account_id]) ? __('Twitch vinculada em').' '.Illuminate\Support\Carbon::parse($linkedAt[$app->account_id])->setTimezone($tz)->format('d/m/Y') : __('Twitch não está mais vinculada à conta') }}
                                </span>
                                @if ($refused && $status === 'pending')
                                    <x-badge variant="warning" soft icon="rotate-ccw" class="mt-1">{{ __('Já foi recusado') }} {{ $refused }}x</x-badge>
                                @endif
                            </td>
                            <td class="align-top">
                                @can('players.view')
                                    <a href="{{ route('admin.players.show', $app->account_id) }}" class="rt-link font-semibold">{{ $account?->name ?? '#'.$app->account_id }}</a>
                                @else
                                    <span class="font-semibold">{{ $account?->name ?? '#'.$app->account_id }}</span>
                                @endcan
                                @if ($account)
                                    <span class="block text-[10px] text-muted">
                                        {{ __('Conta de') }} {{ $account->creation ? Illuminate\Support\Carbon::createFromTimestamp((int) $account->creation)->locale('pt_BR')->diffForHumans(null, true) : '—' }}
                                        @if ((int) $account->lastday > time()) · <span class="text-success">VIP</span>@endif
                                    </span>
                                @endif
                                @if ($main)
                                    <span class="block text-[10px] text-muted">{{ $main->name }} · <x-character.summary :vocation="(int) $main->vocation" :level="$main->level" /></span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap align-top">
                                @if ($status === 'pending')
                                    <x-date :value="$app->created_at" />
                                    <span class="block text-[10px] text-muted"><x-date :value="$app->created_at" format="relative" /></span>
                                @else
                                    <x-badge :variant="$app->statusVariant()" soft>{{ $statuses[$app->status] }}</x-badge>
                                    <span class="block text-[10px] text-muted">
                                        <x-date :value="$app->decided_at ?? $app->updated_at" format="date" />
                                        {{ __('por') }} {{ $app->decider?->name ?? __('comando') }}
                                    </span>
                                    @if ($app->note)<span class="block max-w-xs whitespace-normal text-[11px]">“{{ $app->note }}”</span>@endif
                                @endif
                            </td>
                            <td class="align-top">
                                <form method="POST" action="{{ route('admin.partners.decide', $app) }}" class="flex flex-wrap items-center gap-1.5">
                                    @csrf
                                    <x-input name="note" maxlength="255" list="partner-notes" :placeholder="$status === 'pending' ? __('Mensagem (obrigatória ao recusar)') : __('Mensagem para o streamer')" aria-label="{{ __('Mensagem') }}" class="w-72" />
                                    @if ($status !== 'approved')
                                        <x-button variant="success" size="sm" name="decision" value="approved" icon="check">{{ __('Aprovar') }}</x-button>
                                    @endif
                                    @if ($status === 'pending')
                                        <x-button variant="danger" size="sm" name="decision" value="rejected" icon="x" :data-confirm="__('Recusar o canal :channel?', ['channel' => $app->channel])">{{ __('Recusar') }}</x-button>
                                    @elseif ($status === 'approved')
                                        <x-button variant="danger" size="sm" name="decision" value="rejected" icon="user-x" :data-confirm="__('Encerrar a parceria do canal :channel? O streamer vê a mensagem na conta dele.', ['channel' => $app->channel])">{{ __('Encerrar') }}</x-button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($applications->hasPages())
                <x-pagination :paginator="$applications" label="{{ __('inscrições') }}" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">{{ __('Ao clicar no campo Mensagem aparecem respostas prontas. Recusar ou encerrar exige uma mensagem: o streamer vê o motivo na página Twitch da conta dele e pode se inscrever de novo.') }}</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
