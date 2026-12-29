@extends('layouts.admin')

@section('title', __('Avisos do site'))

@php
    $local = fn ($date) => $date?->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i');
    $stateBadges = ['active' => [__('No ar'), 'success'], 'scheduled' => [__('Agendado'), 'info'], 'ended' => [__('Encerrado'), 'neutral']];
    $durations = [__('1 hora') => 1 / 24, __('6 horas') => 0.25, __('1 dia') => 1, __('3 dias') => 3, __('7 dias') => 7];
@endphp

@section('header')
    <x-admin.page-header title="{{ __('Avisos do site') }}" :crumbs="[__('Conteúdo') => null]"
        description="{{ __('Faixa no topo de todas as páginas do site: manutenção, evento, problema no servidor. Agende o início e o fim; sem fim, fica até alguém encerrar.') }}" />
@endsection

@section('content')
    <x-admin.card :title="$editing ? __('Editar aviso') : __('Novo aviso')" :icon="$editing ? 'pencil' : 'plus'">
        <form method="POST" action="{{ $editing ? route('admin.notices.update', $editing) : route('admin.notices.store') }}" class="space-y-3">
            @csrf
            @if ($editing) @method('PUT') @endif
            <x-textarea name="message" label="{{ __('Mensagem') }}" mark="required" rows="2" minlength="5" maxlength="300" required
                placeholder="{{ __('Ex.: Manutenção hoje às 6h. O servidor volta por volta das 7h.') }}" :value="old('message', $editing?->message)" />

            <div>
                <x-form.label mark="required">{{ __('Tipo') }}</x-form.label>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($types as $value => $label)
                        <x-radio name="type" :value="$value" :checked="old('type', $editing?->type ?? 'info') === $value">{{ $label }}</x-radio>
                    @endforeach
                </div>
                <x-form.error name="type" />
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="link_url" label="Link" icon="link" mark="optional" maxlength="255" :value="old('link_url', $editing?->link_url)"
                    placeholder="/news/12 ou https://discord.gg/..." hint="{{ __('Página do site (começando com /) ou endereço completo.') }}" />
                <x-field name="link_label" label="{{ __('Texto do link') }}" mark="optional" maxlength="40" :value="old('link_label', $editing?->link_label)"
                    placeholder="{{ __('Saiba mais') }}" />
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="starts_at" type="datetime-local" label="{{ __('Início') }}" mark="optional" :value="old('starts_at', $local($editing?->starts_at))"
                    hint="{{ __('Vazio = agora.') }}" />
                <div>
                    <x-field name="ends_at" type="datetime-local" label="{{ __('Fim') }}" mark="optional" :value="old('ends_at', $local($editing?->ends_at))"
                        hint="{{ __('Vazio = fica até alguém encerrar.') }}" />
                    <div class="mt-1.5 flex flex-wrap gap-1">
                        @foreach ($durations as $label => $days)
                            <button type="button" class="rt-admin-chip" data-date-add="{{ $days }}" data-date-from="starts_at" data-date-to="ends_at" data-date-now="{{ $local(now()) }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            <x-checkbox name="dismissible" unchecked="0" :checked="old('dismissible', $editing?->dismissible ?? true)" hint="{{ __('Desmarque para avisos que todos precisam ver (ex.: manutenção começando).') }}">
                {{ __('O jogador pode fechar o aviso') }}
            </x-checkbox>

            <div class="flex justify-end gap-2">
                @if ($editing)
                    <x-button variant="secondary" size="sm" :href="route('admin.notices')">{{ __('Cancelar') }}</x-button>
                @endif
                <x-button size="sm" :icon="$editing ? 'save' : 'megaphone'">{{ $editing ? __('Salvar') : __('Publicar') }}</x-button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card :title="__('No ar e agendados')" icon="megaphone" flush>
        @if ($current->isEmpty())
            <x-admin.empty icon="megaphone">{{ __('Nenhum aviso no ar nem agendado.') }}</x-admin.empty>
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
                                    {{ __('sem fim') }}
                                @endif
                            </span>
                            @unless ($notice->dismissible)<span>{{ __('· não dá para fechar') }}</span>@endunless
                            <span>· {{ $notice->author?->name ?? __('equipe') }}</span>
                            <span class="ml-auto flex flex-wrap gap-1.5">
                                <x-button variant="secondary" size="sm" icon="pencil" :href="route('admin.notices', ['edit' => $notice->id])">{{ __('Editar') }}</x-button>
                                <form method="POST" action="{{ route('admin.notices.end', $notice) }}" data-confirm="{{ __('Tirar este aviso do site agora?') }}">
                                    @csrf
                                    <x-button variant="secondary" size="sm" icon="square">{{ __('Encerrar') }}</x-button>
                                </form>
                                <form method="POST" action="{{ route('admin.notices.destroy', $notice) }}" data-confirm="{{ __('Excluir este aviso? Ele some também do histórico.') }}">
                                    @csrf @method('DELETE')
                                    <x-button variant="danger" size="sm" icon="trash-2" aria-label="{{ __('Excluir') }}" :data-tooltip="__('Excluir')" />
                                </form>
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.card>

    @if ($ended->isNotEmpty())
        <x-admin.card :title="__('Encerrados')" icon="history" flush>
            <x-table scroll>
                <thead><tr><th>{{ __('Aviso') }}</th><th>{{ __('Tipo') }}</th><th>{{ __('No ar') }}</th><th>{{ __('Por') }}</th><th><span class="sr-only">{{ __('Ações') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($ended as $notice)
                        <tr>
                            <td class="max-w-md whitespace-normal">{{ $notice->message }}</td>
                            <td>{{ $notice->typeLabel() }}</td>
                            <td class="whitespace-nowrap text-[11px]"><x-date :value="$notice->starts_at" /> → <x-date :value="$notice->ends_at" /></td>
                            <td>{{ $notice->author?->name ?? '—' }}</td>
                            <td class="text-right">
                                <x-button variant="secondary" size="sm" icon="copy" :href="route('admin.notices', ['edit' => $notice->id])" :data-tooltip="__('Editar e reagendar')">{{ __('Reusar') }}</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    @endif
@endsection
