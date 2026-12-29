@extends('layouts.admin')

@section('title', 'Site Notices')

@php
    $local = fn ($date) => $date?->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i');
    $stateBadges = ['active' => ['No ar', 'success'], 'scheduled' => ['Scheduled', 'info'], 'ended' => ['Encerrado', 'neutral']];
    $durations = ['1 hora' => 1 / 24, '6 horas' => 0.25, '1 dia' => 1, '3 dias' => 3, '7 dias' => 7];
@endphp

@section('header')
    <x-admin.page-header title="Site Notices" :crumbs="['Content' => null]"
        description="Track at the top of all site pages: maintenance, event, server problem. Schedule the start and end; never-ending, stay until someone closes." />
@endsection

@section('content')
    <x-admin.card :title="$editing ? 'Edit Warning' : 'New warning'" :icon="$editing ? 'pencil' : 'plus'">
        <form method="POST" action="{{ $editing ? route('admin.notices.update', $editing) : route('admin.notices.store') }}" class="space-y-3">
            @csrf
            @if ($editing) @method('PUT') @endif
            <x-textarea name="message" label="Message" mark="required" rows="2" minlength="5" maxlength="300" required
                placeholder="E.g. Maintenance today at 6:00, server's back around 7:00." :value="old('message', $editing?->message)" />

            <div>
                <x-form.label mark="required">Type</x-form.label>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($types as $value => $label)
                        <x-radio name="type" :value="$value" :checked="old('type', $editing?->type ?? 'info') === $value">{{ $label }}</x-radio>
                    @endforeach
                </div>
                <x-form.error name="type" />
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="link_url" label="Link" icon="link" mark="optional" maxlength="255" :value="old('link_url', $editing?->link_url)"
                    placeholder="/news/12 ou https://discord.gg/..." hint="Site page (starting with /) or full address." />
                <x-field name="link_label" label="Link Text" mark="optional" maxlength="40" :value="old('link_label', $editing?->link_label)"
                    placeholder="Learn more" />
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="starts_at" type="datetime-local" label="Start" mark="optional" :value="old('starts_at', $local($editing?->starts_at))"
                    hint="Empty = now." />
                <div>
                    <x-field name="ends_at" type="datetime-local" label="The End" mark="optional" :value="old('ends_at', $local($editing?->ends_at))"
                        hint="Empty = stay until someone closes." />
                    <div class="mt-1.5 flex flex-wrap gap-1">
                        @foreach ($durations as $label => $days)
                            <button type="button" class="rt-admin-chip" data-date-add="{{ $days }}" data-date-from="starts_at" data-date-to="ends_at" data-date-now="{{ $local(now()) }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            <x-checkbox name="dismissible" unchecked="0" :checked="old('dismissible', $editing?->dismissible ?? true)" hint="Uncheck for warnings that everyone needs to see (e.g. starting maintenance).">
                The player can close the warning
            </x-checkbox>

            <div class="flex justify-end gap-2">
                @if ($editing)
                    <x-button variant="secondary" size="sm" :href="route('admin.notices')">Cancel</x-button>
                @endif
                <x-button size="sm" :icon="$editing ? 'save' : 'megaphone'">{{ $editing ? 'Save' : 'Publicar' }}</x-button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="No ar e agendados" icon="megaphone" flush>
        @if ($current->isEmpty())
            <x-admin.empty icon="megaphone">No warning in the air or scheduled.</x-admin.empty>
        @else
            <ul class="divide-y divide-line">
                @foreach ($current as $notice)
                    <li class="space-y-2 p-3">
                        <x-site-notice :notice="$notice->toDisplay()" preview />
                        <div class="flex flex-wrap items-center gap-2 text-[11px] text-muted">
                            <x-badge :variant="$stateBadges[$notice->state()][1]" soft>{{ $stateBadges[$notice->state()][0] }}</x-badge>
                            <span>
                                <x-date :value="$notice->starts_at" /> →
                                @if ($notice->ends_at)
                                    <x-date :value="$notice->ends_at" />
                                @else
                                    endless
                                @endif
                            </span>
                            @unless ($notice->dismissible)<span>· can't close</span>@endunless
                            <span>· {{ $notice->author?->name ?? 'equipe' }}</span>
                            <span class="ml-auto flex flex-wrap gap-1.5">
                                <x-button variant="secondary" size="sm" icon="pencil" :href="route('admin.notices', ['edit' => $notice->id])">Edit</x-button>
                                <form method="POST" action="{{ route('admin.notices.end', $notice) }}" data-confirm="Take this notice off the site now?">
                                    @csrf
                                    <x-button variant="secondary" size="sm" icon="square">Encerrar</x-button>
                                </form>
                                <form method="POST" action="{{ route('admin.notices.destroy', $notice) }}" data-confirm="Delete this warning? It also disappears from the history.">
                                    @csrf @method('DELETE')
                                    <x-button variant="danger" size="sm" icon="trash-2" aria-label="Delete" data-tooltip="Excluir" />
                                </form>
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.card>

    @if ($ended->isNotEmpty())
        <x-admin.card title="Encerrados" icon="history" flush>
            <x-table scroll>
                <thead><tr><th>Warning</th><th>Type</th><th>No ar</th><th>Por</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($ended as $notice)
                        <tr>
                            <td class="max-w-md whitespace-normal">{{ $notice->message }}</td>
                            <td>{{ $notice->typeLabel() }}</td>
                            <td class="whitespace-nowrap text-[11px]"><x-date :value="$notice->starts_at" /> → <x-date :value="$notice->ends_at" /></td>
                            <td>{{ $notice->author?->name ?? '—' }}</td>
                            <td class="text-right">
                                <x-button variant="secondary" size="sm" icon="copy" :href="route('admin.notices', ['edit' => $notice->id])" data-tooltip="Editar e reagendar">Reusar</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    @endif
@endsection
