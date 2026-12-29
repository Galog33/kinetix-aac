@extends('layouts.app')

@section('title', 'Twitch')

@section('content')
    <x-panel title="Twitch" icon="twitch">
        <x-status />
        <x-alert error="twitch" class="mb-3" />
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <p>Link your Twitch account and subscribe your channel to the partner program.</p>
            <a href="{{ route('account') }}" class="rt-link inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Back to my account</a>
        </div>
    </x-panel>

    <x-panel title="Twitch Account" icon="twitch">
        <div class="flex items-start gap-3">
            <span class="conn-logo conn-logo-twitch"><x-icon name="twitch" class="w-5 h-5" /></span>
            <div class="min-w-0 flex-1">
                @if ($connection)
                    <p class="text-sm font-bold">Linked Twitch</p>
                    <p class="text-[11px]">Canal: <a href="https://twitch.tv/{{ rawurlencode($connection->provider_name ?? '') }}" target="_blank" rel="noopener noreferrer" class="rt-link font-semibold">{{ $connection->provider_name }}</a></p>
                @else
                    <p class="text-sm font-bold">Your Twitch is not yet linked</p>
                    <p class="text-[11px] text-muted">Linking takes a click and is the first step to sign up as a partner.</p>
                @endif
            </div>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            @if ($connection)
                <form method="POST" action="{{ route('account.connections.destroy', 'twitch') }}" data-confirm="Untying Twitch?">@csrf @method('DELETE')
                    <x-button variant="danger" size="sm">Untying</x-button>
                </form>
            @elseif ($configured)
                <x-button size="sm" icon="twitch" :href="route('connections.redirect', ['provider' => 'twitch', 'back' => 'twitch'])">Conectar Twitch</x-button>
            @else
                <x-button size="sm" icon="twitch" disabled title="Not yet available" href="#">Conectar Twitch</x-button>
            @endif
            <x-button variant="secondary" size="sm" href="#parceiros">Sou streamer</x-button>
        </div>
    </x-panel>

    <div id="parceiros">
        <x-panel :title="'Programa de Parceiros '.config('ot.name')" icon="radio">
            <p class="text-xs">♪ Make it live from {{ config('ot.name') }} and show up as a server partner.</p>
            <h3 class="mt-3 text-xs font-bold">How Partnership Works</h3>
            <ol class="mt-1 list-decimal space-y-0.5 pl-5 text-[11px]">
                <li>Connect your Twitch channel up here and click "Subscribe to my channel".</li>
                <li>The staff scans your channel. You follow the status right here.</li>
                <li>Approved, your channel will be released as a server partner.</li>
            </ol>
            @if (config('ot.twitch.partner_requirements'))<p class="mt-2 text-[10px] text-muted">Requisitos: {{ config('ot.twitch.partner_requirements') }}</p>@endif

            @if ($application)
                <x-card class="mt-3 text-xs">
                    Channel Registration <strong>{{ $application->channel }}</strong>:
                    <strong @class(['text-success' => $application->status === 'approved', 'text-danger' => $application->status === 'rejected'])>{{ \App\Models\TwitchPartnerApplication::STATUSES[$application->status] }}</strong>
                    @if ($application->note)<p class="mt-1 text-[11px]">{{ $application->note }}</p>@endif
                </x-card>
            @endif

            @if (! $open)
                <x-alert type="error" class="mt-3 text-[11px]">
                    <p class="font-semibold">Registration for the partner program is now closed.</p>
                    <p class="mt-0.5">Reason: {{ config('ot.twitch.partner_closed_reason') }}</p>
                </x-alert>
            @endif

            @if (! $application || $application->status === 'rejected')
                <form method="POST" action="{{ route('account.twitch.apply') }}" class="mt-3 flex justify-end">
                    @csrf
                    <x-button size="sm" icon="twitch" :disabled="! $open || ! $connection" :title="$connection ? null : 'Link to Twitch first'">Sign up my channel</x-button>
                </form>
            @endif
        </x-panel>
    </div>
@endsection
