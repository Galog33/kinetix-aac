@extends('layouts.app')

@section('title', __('Candidatura a Tutor'))

@section('content')
    <x-panel :title="__('Candidatura a Tutor')" icon="graduation-cap">
        <x-status />
        <x-back-link :href="route('support')" class="mb-3">{{ __('Voltar para o suporte') }}</x-back-link>
        <p class="text-xs">{{ __('Tutores ajudam os novatos no canal Help, explicam as regras e avisam a equipe sobre problemas. Não têm poder de punir: o trabalho é orientar.') }}</p>
        <x-table variant="info" class="mt-3">
            <tr><th>{{ __('Personagem') }}</th><td>Level {{ $minLevel }} {{ __('ou mais') }}</td></tr>
            <tr><th>{{ __('Conta') }}</th><td>{{ __('Criada há pelo menos') }} {{ $minDays }} {{ __('dias, sem punição recente') }}</td></tr>
            <tr><th>{{ __('Postura') }}</th><td>{{ __('Paciência, educação e bom português') }}</td></tr>
        </x-table>
    </x-panel>

    @if ($application && $application->status !== 'rejected')
        <x-panel title="{{ __('Sua candidatura') }}" icon="clipboard-list">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <x-badge :variant="$application->statusVariant()" soft>{{ \App\Models\TutorApplication::STATUSES[$application->status] }}</x-badge>
                <span>{{ $application->character_name }} {{ __('· enviada em') }} <x-date :value="$application->created_at" format="date" /></span>
            </div>
            @if ($application->note)
                <x-alert type="info" class="mt-3">{{ __('Mensagem da equipe:') }} {{ $application->note }}</x-alert>
            @elseif ($application->status === 'pending')
                <p class="mt-2 text-[11px] text-muted">{{ __('A equipe responde por aqui. Não precisa abrir ticket.') }}</p>
            @endif
        </x-panel>
    @else
        <x-panel title="{{ __('Enviar candidatura') }}" icon="send">
            @if ($application)
                <x-alert type="warning" class="mb-3">{{ __('Sua candidatura anterior foi recusada') }}{{ $application->note ? ': '.$application->note : '.' }} {{ __('Você pode enviar de novo.') }}</x-alert>
            @endif
            @if ($characters->isEmpty())
                <x-alert type="info">{{ __('Você ainda não tem um personagem com level') }} {{ $minLevel }}. {{ __('Volte quando tiver!') }}</x-alert>
            @else
                <form method="POST" action="{{ route('account.tutor.apply') }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <x-form-select name="character_name" label="{{ __('Personagem') }}" icon="user" mark="required" required :options="$characters->all()" placeholder="{{ __('Selecione...') }}" />
                        <x-field name="hours_per_week" type="number" label="{{ __('Horas por semana') }}" icon="clock" mark="required" min="1" max="80" required />
                        <x-field name="languages" label="{{ __('Idiomas') }}" icon="languages" mark="required" maxlength="100" required placeholder="{{ __('Português, Espanhol...') }}" />
                    </div>
                    <x-textarea name="experience" label="{{ __('Experiência') }}" mark="required" rows="4" minlength="30" maxlength="2000" required
                        placeholder="{{ __('Há quanto tempo joga, se já foi tutor ou moderador em outro jogo...') }}" />
                    <x-textarea name="motivation" label="{{ __('Por que quer ser tutor?') }}" mark="required" rows="4" minlength="30" maxlength="2000" required />
                    <div class="flex justify-end border-t border-line pt-3">
                        <x-button icon="send">{{ __('Enviar candidatura') }}</x-button>
                    </div>
                </form>
            @endif
        </x-panel>
    @endif
@endsection
