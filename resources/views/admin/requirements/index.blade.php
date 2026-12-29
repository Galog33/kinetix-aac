@extends('layouts.admin')

@section('title', 'Pendencies')

@section('header')
    <x-admin.page-header title="Pendencies" :crumbs="['Jogadores' => null]"
        description="What the staff asked for and the player himself solves by the site. To create, open the account chip, Requirements tab." />
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($filters as $key => $label)
                    <x-admin.chip :href="route('admin.requirements', ['filter' => $key])" :active="$filter === $key" :count="$counts[$key] ?? null" :alert="$key === 'overdue'">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
        </x-slot:actions>

        @if ($requirements->isEmpty())
            <x-admin.empty icon="list-checks">No to-do in this situation.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead><tr><th>Account</th><th>Pendence</th><th>Situation</th><th>Time limit</th><th>Created by</th><th>Result</th></tr></thead>
                <tbody>
                    @foreach ($requirements as $r)
                        <tr>
                            <td><a href="{{ route('admin.players.show', ['account' => $r->account_id, 'tab' => 'requirements']) }}" class="rt-link font-semibold">{{ $r->account?->name ?? '#'.$r->account_id }}</a></td>
                            <td>
                                <span class="inline-flex items-center gap-1"><x-icon :name="$r->typeIcon()" class="h-3 w-3" />{{ $r->typeLabel() }}</span>
                                @if ($r->player_name)<span class="block text-[10px] text-muted">{{ $r->player_name }}</span>@endif
                            </td>
                            <td><x-badge :variant="$r->statusVariant()" soft>{{ $r->statusLabel() }}</x-badge></td>
                            <td class="whitespace-nowrap"><x-date :value="$r->due_at" /></td>
                            <td class="whitespace-nowrap">{{ $r->creator?->name ?? '—' }}<span class="block text-[10px] text-muted"><x-date :value="$r->created_at" format="date" /></span></td>
                            <td class="max-w-xs whitespace-normal text-[11px]">{{ $r->resolution ?? ($r->expired_at && $r->type === 'rename_character' ? 'Character blocked by name.' : '—') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($requirements->hasPages())
                <x-pagination :paginator="$requirements" label="to-dos" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">An expired name-change requirement locks the character until the player changes the name; canceling the requirement removes the lock.</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
