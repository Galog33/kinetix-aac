@extends('layouts.app')

@section('title', __('Registro —').' '.$guild->name)

@section('content')
    <x-panel :title="__('Registro — :guild', ['guild' => $guild->name])" icon="scroll-text">
        <div class="mb-3">
            <x-back-link :href="route('guilds.show', $guild->name)">{{ __('Voltar para a Guilda') }}</x-back-link>
        </div>
        <p class="mb-3 text-xs text-muted">{{ $readOnly ? __('O que aconteceu na guilda nos últimos 30 dias. Só membros veem este registro.') : __('O que foi feito na guilda pelo site. Só membros veem este registro. Fins de guerra por kills ou por tempo acontecem no jogo e aparecem na página de Guerras.') }}</p>

        @if ($events->isEmpty())
            <x-alert type="info">{{ __('Nada registrado ainda.') }}</x-alert>
        @else
            <x-table>
                <thead><tr><th class="w-32">{{ __('Data') }}</th><th>{{ __('Evento') }}</th></tr></thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td class="whitespace-nowrap text-muted"><x-date :value="$event->created_at" /></td>
                            <td><span class="inline-flex items-start gap-1.5"><x-icon :name="$event->icon()" class="mt-0.5 h-3.5 w-3.5 shrink-0" />{{ $event->text() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <x-pagination :paginator="$events" label="{{ __('eventos') }}" />
        @endif
    </x-panel>
@endsection
