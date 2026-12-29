@extends('layouts.admin')

@section('title', __('Alertas no Discord'))

@section('header')
    <x-admin.page-header :title="__('Alertas no Discord')" :crumbs="[__('Sistema') => null]"
        description="{{ __('Avisos automáticos num canal da equipe, conferidos a cada 5 minutos. Cada problema é avisado uma vez; vários do mesmo tipo vão juntos.') }}" />
@endsection

@section('content')
    <x-alert error="alerts" />

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <x-admin.card title="{{ __('Situação') }}" icon="bell-ring" class="self-start">
            @if ($enabled)
                <x-alert type="success" :title="__('Alertas ligados')">
                    {{ __('O webhook está configurado.') }}{{ $hasRole ? ' '.__('Quando um mundo cai, o cargo configurado é marcado.') : ' '.__('Nenhum cargo é marcado quando um mundo cai (OT_ALERTS_DISCORD_ROLE vazio).') }}
                </x-alert>
            @else
                <x-alert type="warning" :title="__('Alertas desligados')">
                    {{ __('No Discord: Configurações do canal da equipe › Integrações › Webhooks › Novo webhook › Copiar URL.') }}
                    {{ __('Cole a URL em') }} <code>OT_ALERTS_DISCORD_WEBHOOK</code> {{ __('no .env do servidor. Opcional: o ID de um cargo em') }} <code>OT_ALERTS_DISCORD_ROLE</code> {{ __('para marcá-lo quando um mundo cair.') }}
                </x-alert>
            @endif
            <form method="POST" action="{{ route('admin.alerts.test') }}" class="mt-3">
                @csrf
                <x-button variant="secondary" icon="send" :disabled="! $enabled">{{ __('Enviar mensagem de teste') }}</x-button>
            </form>
        </x-admin.card>

        <x-admin.card title="{{ __('O que é avisado') }}" icon="list-checks" flush class="self-start">
            <x-table variant="info">
                <tbody>
                    <tr><th>{{ __('Mundo fora do ar') }}</th><td>{{ __('Dois retratos seguidos sem resposta (cerca de 5 min). Avisa de novo quando volta.') }}@if ($openOutages) <x-badge variant="danger" soft>{{ $openOutages }} {{ __('em aberto') }}</x-badge>@endif</td></tr>
                    <tr><th>{{ __('Pedido pago sem crédito') }}</th><td>{{ __('Pago há mais de') }} {{ config('ot.alerts.uncredited_minutes') }} {{ __('min e as coins ou o VIP ainda não entraram.') }}</td></tr>
                    <tr><th>{{ __('Ticket fora do prazo') }}</th><td>{{ __('Prioridade urgente ou alta sem resposta da equipe no prazo.') }}</td></tr>
                    <tr><th>{{ __('Fraude grave') }}</th><td>{{ __('Alerta novo de gravidade "Grave" no Antifraude.') }}</td></tr>
                    <tr><th>{{ __('Aprovação de coins') }}</th><td>{{ __('Pedido novo de ajuste de coins esperando outra pessoa da equipe aprovar.') }}</td></tr>
                    <tr><th>{{ __('Denúncias acumuladas') }}</th><td>{{ __('Personagem com') }} {{ config('ot.tickets.report_hot') }} {{ __('ou mais denúncias em aberto.') }}</td></tr>
                </tbody>
            </x-table>
        </x-admin.card>
    </div>

    <x-admin.card title="{{ __('Avisos enviados') }}" icon="history" flush>
        @if ($alerts->isEmpty())
            <x-admin.empty icon="bell">{{ __('Nenhum aviso enviado ainda.') }}</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>{{ __('Enviado em') }}</th><th>{{ __('Tipo') }}</th><th>{{ __('Aviso') }}</th><th>{{ __('Resolvido') }}</th></tr></thead>
                <tbody>
                    @foreach ($alerts as $alert)
                        <tr>
                            <td class="whitespace-nowrap"><x-date :value="$alert->sent_at" /></td>
                            <td class="whitespace-nowrap">{{ $alert->kindLabel() }}</td>
                            <td>{{ str($alert->title)->replaceMatches('/\[(.*?)\]\(.*?\)/', '$1') }}</td>
                            <td class="whitespace-nowrap">
                                @if ($alert->kind !== 'world_down')
                                    <span class="text-muted">—</span>
                                @elseif ($alert->resolved_at)
                                    <x-date :value="$alert->resolved_at" format="d/m H:i" />
                                @else
                                    <x-badge variant="danger" soft>{{ __('Ainda fora do ar') }}</x-badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <x-pagination :paginator="$alerts" label="{{ __('Páginas dos avisos') }}" class="p-3" />
        @endif
    </x-admin.card>
@endsection
