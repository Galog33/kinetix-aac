@extends('layouts.admin')

@section('title', 'Parceiros Twitch')

@php
    $tz = config('app.timezone');
@endphp

@section('header')
    <x-admin.page-header title="Parceiros Twitch" :crumbs="['Suporte' => null]" description="Streamers who asked to join the partner program, message pops up for the streamer in his account.">
        <x-slot:meta>
            <x-admin.meta :icon="$open ? 'door-open' : 'door-closed'">Registration {{ $open ? 'abertas' : 'fechadas' }} no site</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="In analysis" icon="hourglass" :href="route('admin.partners')" :alert="($stats['oldestDays'] ?? 0) >= 7"
            :hint="$stats['oldestDays'] === null ? 'No one\'s waiting' : 'The oldest waits there '.$stats['oldestDays'].' '.($stats['oldestDays'] === 1 ? 'dia' : 'dias')">{{ $stats['pending'] }}</x-admin.kpi>
        <x-admin.kpi label="Parceiros" icon="twitch" :href="route('admin.partners', ['status' => 'approved'])" hint="Channels in the program now">{{ $stats['partners'] }}</x-admin.kpi>
        <x-admin.kpi label="Approved in 30 days" icon="user-check" hint="New partners in the period">{{ $stats['approved30'] }}</x-admin.kpi>
        <x-admin.kpi label="Rate of approval" icon="percent" hint="Entries already decided">{{ $stats['approvalRate'] === null ? '—' : $stats['approvalRate'].'%' }}</x-admin.kpi>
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
            <x-search-bar :action="route('admin.partners')" :value="$search" placeholder="Account channel or name" :keep="['status' => $status]" />
        </x-slot:actions>

        @if ($applications->isEmpty())
            <x-admin.empty icon="twitch">{{ $search !== '' ? 'No inscriptions found.' : ($status === 'pending' ? 'No registration waiting for an evaluation.' : 'No inscription in this situation.') }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>Canal</th>
                        <th>Account</th>
                        <th>{{ $status === 'pending' ? 'Sent' : 'Decision' }}</th>
                        <th>{{ $status === 'pending' ? 'Decidir' : ($status === 'approved' ? 'Encerrar parceria' : 'Rever') }}</th>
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
                                    {{ isset($linkedAt[$app->account_id]) ? 'Twitch linked in '.Illuminate\Support\Carbon::parse($linkedAt[$app->account_id])->setTimezone($tz)->format('d/m/Y') : 'Twitch is no longer linked to the account' }}
                                </span>
                                @if ($refused && $status === 'pending')
                                    <x-badge variant="warning" soft icon="rotate-ccw" class="mt-1">It's already been refused. {{ $refused }}x</x-badge>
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
                                        Account of {{ $account->creation ? Illuminate\Support\Carbon::createFromTimestamp((int) $account->creation)->locale('en')->diffForHumans(null, true) : '—' }}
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
                                        por {{ $app->decider?->name ?? 'comando' }}
                                    </span>
                                    @if ($app->note)<span class="block max-w-xs whitespace-normal text-[11px]">“{{ $app->note }}”</span>@endif
                                @endif
                            </td>
                            <td class="align-top">
                                <form method="POST" action="{{ route('admin.partners.decide', $app) }}" class="flex flex-wrap items-center gap-1.5">
                                    @csrf
                                    <x-input name="note" maxlength="255" list="partner-notes" :placeholder="$status === 'pending' ? 'Message (required to refuse)' : 'Message to streamer'" aria-label="Message" class="w-72" />
                                    @if ($status !== 'approved')
                                        <x-button variant="success" size="sm" name="decision" value="approved" icon="check">Aprovar</x-button>
                                    @endif
                                    @if ($status === 'pending')
                                        <x-button variant="danger" size="sm" name="decision" value="rejected" icon="x" data-confirm="Recusar o canal {{ $app->channel }}?">Recusar</x-button>
                                    @elseif ($status === 'approved')
                                        <x-button variant="danger" size="sm" name="decision" value="rejected" icon="user-x" data-confirm="Encerrar a parceria do canal {{ $app->channel }}? O streamer vê a mensagem na conta dele.">Encerrar</x-button>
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
                <x-pagination :paginator="$applications" label="registrations" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">Clicking on the Message field shows ready answers. Refuse or close requires a message: the streamer sees the reason on the Twitch page of his account and can sign up again.</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
