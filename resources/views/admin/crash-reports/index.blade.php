@extends('layouts.admin')

@section('title', 'Client Errors')

@section('header')
    <x-admin.page-header title="Client Errors" :crumbs="['Suporte' => null]"
        description="Reports that the client sends when it closed with error in the last session. Who cancels the window sends only version, system and type of error." />
@endsection

@section('content')
    @if ($common->isNotEmpty())
        <x-admin.card title="Most common in 30 days" icon="chart-column" flush>
            <x-table scroll>
                <thead><tr><th>Error</th><th>Reports</th></tr></thead>
                <tbody>
                    @foreach ($common as $row)
                        <tr><td>{{ $row->exception }}</td><td><x-number :value="$row->total" /></td></tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    @endif

    <x-admin.card title="Reports" icon="triangle-alert" flush>
        <x-slot:actions>
            <div class="flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.crash-reports')" :active="! $full">All</x-admin.chip>
                <x-admin.chip :href="route('admin.crash-reports', ['full' => 1])" :active="$full">Complete only</x-admin.chip>
            </div>
        </x-slot:actions>
        @if ($reports->isEmpty())
            <x-admin.empty icon="circle-check">No report of error.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Date</th><th>Error</th><th>Version</th><th>Sistema</th><th>Comment</th><th></th></tr></thead>
                <tbody>
                    @foreach ($reports as $report)
                        <tr>
                            <td class="whitespace-nowrap"><x-date :value="$report->created_at" /></td>
                            <td>{{ $report->exception ?? 'Not reported' }}</td>
                            <td class="whitespace-nowrap">{{ $report->app_version ?? '—' }}</td>
                            <td>{{ $report->operating_system ?? '—' }}</td>
                            <td class="max-w-md">{{ $report->full ? (str($report->comment)->limit(120)->value() ?: 'No comment') : 'Minimum data only' }}</td>
                            <td><x-button variant="secondary" size="sm" icon="eye" :href="route('admin.crash-reports.show', $report)">Ver</x-button></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($reports->hasPages())
                <x-pagination :paginator="$reports" label="reports" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">{{ $days > 0 ? "Reports are deleted after {$days} days." : 'Reports aren\'t erased by themselves.' }}</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
