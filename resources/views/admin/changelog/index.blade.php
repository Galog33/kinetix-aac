@extends('layouts.admin')

@section('title', 'Changelog')

@section('header')
    <x-admin.page-header title="Changelog" :crumbs="[__('Conteúdo') => null]" description="{{ __('Versões do cliente e do servidor com a lista de alterações.') }}">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" :href="route('changelog')" icon="external-link" target="_blank">{{ __('Ver no site') }}</x-button>
            <x-button variant="success" size="sm" :href="route('admin.changelog.create')" icon="plus">{{ __('Nova versão') }}</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.changelog')" :active="$type === ''" :count="$counts['']">{{ __('Todas') }}</x-admin.chip>
                @foreach ($types as $key => $label)
                    <x-admin.chip :href="route('admin.changelog', ['type' => $key])" :active="$type === $key" :count="$counts[$key] ?? 0">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
        </x-slot:actions>

        @if ($releases->isEmpty())
            <x-admin.empty icon="scroll-text">{{ __('Nenhuma versão cadastrada ainda.') }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>{{ __('Versão') }}</th>
                        <th>{{ __('Categoria') }}</th>
                        <th>{{ __('Alterações') }}</th>
                        <th>{{ __('Situação') }}</th>
                        <th>{{ __('Publicação') }}</th>
                        <th class="text-right">{{ __('Ações') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($releases as $release)
                        <tr data-href="{{ route('admin.changelog.edit', $release) }}" class="cursor-pointer">
                            <td><a href="{{ route('admin.changelog.edit', $release) }}" class="rt-link font-semibold">{{ $release->version }}</a></td>
                            <td>{{ $release->typeLabel() }}</td>
                            <td>{{ count($release->items()) }}</td>
                            <td><x-badge :variant="$release->statusVariant()" soft>{{ $release->statusLabel() }}</x-badge></td>
                            <td class="whitespace-nowrap"><x-date :value="$release->published_at" empty="—" /></td>
                            <td class="whitespace-nowrap text-right">
                                <x-button size="sm" :href="route('admin.changelog.edit', $release)" icon="pencil">{{ __('Editar') }}</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($releases->hasPages())
            <x-slot:footer><x-pagination :paginator="$releases" label="{{ __('versões') }}" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
