@extends('layouts.app')

@section('title', 'Log In')

@section('content')
    <x-panel title="Log In" icon="log-in">
        <p class="text-xs mb-4">Access your account to manage your characters and join the community.</p>
        <x-status />

        <form method="POST" action="{{ route('login.store') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-[1fr_1fr_auto] gap-4 items-start">
                <x-field name="login" label="Account or email" icon="mail" placeholder="your account or your@email.com" autocomplete="username" required autofocus />
                <x-field name="password" label="Password" type="password" icon="lock" placeholder="Your password" autocomplete="current-password" required />
                <x-button size="lg" icon="log-in" class="md:mt-[21px]">Log In</x-button>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('password.request') }}" class="rt-link inline-flex items-center gap-1 text-[10px]"><x-icon name="key-round" class="w-3 h-3" />Did you forget the password?</a>
                <a href="{{ route('register') }}" class="rt-link inline-flex items-center gap-1 text-[10px]"><x-icon name="user-plus" class="w-3 h-3" />Still no account? Create account</a>
            </div>
        </form>

        @php($social = array_filter(['google' => 'Enter with Google', 'discord' => 'Enter Discord'], fn ($p) => \App\Models\AccountConnection::configured($p), ARRAY_FILTER_USE_KEY))
        @if ($social)
            <div class="mt-4 border-t border-line pt-3 flex flex-wrap justify-center gap-2">
                @foreach ($social as $provider => $label)
                    <x-button variant="secondary" size="sm" :href="route('connections.redirect', $provider)">{{ $label }}</x-button>
                @endforeach
            </div>
            <p class="mt-1 text-center text-[10px] text-muted">Works after linking the account to My Account › Connected Accounts.</p>
        @endif
    </x-panel>
@endsection
