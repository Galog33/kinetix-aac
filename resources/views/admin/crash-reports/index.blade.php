@extends('layouts.admin')

@section('title', __('Erros do client'))

@section('header')
    <x-admin.page-header title="{{ __('Erros do client') }}" :crumbs="[__('Suporte') => null]"
        description="{{ __('Relatórios que o client envia quando fechou com erro na última sessão. Quem cancela a janela envia só versão, sistema e tipo do erro.') }}" />
@endsection

@section('content')
    @if ($common->isNotEmpty())
        <x-admin.card title="{{ __('Mais comuns em 30 dias') }}" icon="chart-column" flush>
            <x-table scroll>
                <thead><tr><th>{{ __('Erro') }}</th><th>{{ __('Relatórios') }}</th></tr></thead>
                <tbody>
                    @foreach ($common as $row)
                        <tr><td>{{ $row->exception }}</td><td><x-number :value="$row->total" /></td></tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    @endif

    <x-admin.card title="{{ __('Relatórios') }}" icon="triangle-alert" flush>
        <x-slot:actions>
            <div class="flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.crash-reports')" :active="! $full">{{ __('Todos') }}</x-admin.chip>
                <x-admin.chip :href="route('admin.crash-reports', ['full' => 1])" :active="$full">{{ __('Só completos') }}</x-admin.chip>
            </div>
        </x-slot:actions>
        @if ($reports->isEmpty())
            <x-admin.empty icon="circle-check">{{ __('Nenhum relatório de erro.') }}</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>{{ __('Data') }}</th><th>{{ __('Erro') }}</th><th>{{ __('Versão') }}</th><th>{{ __('Sistema') }}</th><th>{{ __('Comentário') }}</th><th></th></tr></thead>
                <tbody>
                    @foreach ($reports as $report)
                        <tr>
                            <td class="whitespace-nowrap"><x-date :value="$report->created_at" /></td>
                            <td>{{ $report->exception ?? __('Não informado') }}</td>
                            <td class="whitespace-nowrap">{{ $report->app_version ?? '—' }}</td>
                            <td>{{ $report->operating_system ?? '—' }}</td>
                            <td class="max-w-md">{{ $report->full ? (str($report->comment)->limit(120)->value() ?: __('Sem comentário')) : __('Só dados mínimos') }}</td>
                            <td><x-button variant="secondary" size="sm" icon="eye" :href="route('admin.crash-reports.show', $report)">{{ __('Ver') }}</x-button></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($reports->hasPages())
                <x-pagination :paginator="$reports" label="{{ __('relatórios') }}" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">{{ $days > 0 ? __('Relatórios são apagados depois de :days dias.', ['days' => $days]) : __('Relatórios não são apagados sozinhos.') }}</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
