@extends('layouts.admin')

@section('title', 'Tutores')

@section('header')
    <x-admin.page-header title="Tutores" :crumbs="['Suporte' => null]" description="Applications for the tutoring position. The message appears to the player on the application page." />
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.tutors', ['status' => $key])" :active="$status === $key" :count="$counts[$key] ?? 0" :alert="$key === 'pending'">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
        </x-slot:actions>

        @if ($applications->isEmpty())
            <x-admin.empty icon="graduation-cap">{{ $status === 'pending' ? 'No applications waiting for an evaluation.' : 'No applications in this situation.' }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead><tr><th>Candidato</th><th>Answers</th><th>{{ $status === 'pending' ? 'Decidir' : 'Decision' }}</th></tr></thead>
                <tbody>
                    @foreach ($applications as $app)
                        @php($account = $accounts[$app->account_id] ?? null)
                        <tr>
                            <td class="align-top">
                                <span class="font-semibold">{{ $app->character_name }}</span>
                                <span class="block text-[10px] text-muted">
                                    @can('players.view')
                                        <a href="{{ route('admin.players.show', $app->account_id) }}" class="rt-link">{{ $account?->name ?? '#'.$app->account_id }}</a>
                                    @else
                                        {{ $account?->name ?? '#'.$app->account_id }}
                                    @endcan
                                    · {{ $app->hours_per_week }} h/semana · {{ $app->languages }}
                                </span>
                                <span class="block text-[10px] text-muted">Sent in <x-date :value="$app->created_at" /></span>
                            </td>
                            <td class="max-w-md align-top whitespace-normal text-[11px]">
                                <p><strong>Experience:</strong> {{ $app->experience }}</p>
                                <p class="mt-1"><strong>Motivation:</strong> {{ $app->motivation }}</p>
                            </td>
                            <td class="align-top">
                                @if ($status !== 'pending')
                                    <x-badge :variant="$app->statusVariant()" soft>{{ $statuses[$app->status] }}</x-badge>
                                    <span class="block text-[10px] text-muted"><x-date :value="$app->decided_at" format="date" /> por {{ $app->decider?->name ?? '—' }}</span>
                                    @if ($app->note)<span class="block max-w-xs whitespace-normal text-[11px]">“{{ $app->note }}”</span>@endif
                                @endif
                                <form method="POST" action="{{ route('admin.tutors.decide', $app) }}" class="mt-1 flex flex-wrap items-center gap-1.5">
                                    @csrf
                                    <x-input name="note" maxlength="255" placeholder="Message (required to refuse)" aria-label="Message" class="w-60" />
                                    @if ($status !== 'approved')
                                        <x-button variant="success" size="sm" name="decision" value="approved" icon="check">Aprovar</x-button>
                                    @endif
                                    @if ($status !== 'rejected')
                                        <x-button variant="danger" size="sm" name="decision" value="rejected" icon="x" data-confirm="Recusar a candidatura de {{ $app->character_name }}?">{{ $status === 'approved' ? 'Remove' : 'Recusar' }}</x-button>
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
                <x-pagination :paginator="$applications" label="candidaturas" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">Approving here does not give the position in the game: after approving, change the character group on the server.</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
