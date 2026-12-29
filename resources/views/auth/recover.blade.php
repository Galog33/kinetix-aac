@extends('layouts.app')

@section('title', 'Lost Account?')

@section('content')
    <x-panel title="Lost Account?" icon="key-round">
        <p class="text-xs mb-4">Enter the account email. We will send you a link for you to set a new password.</p>
        <x-status />

        <form method="POST" action="{{ route('password.email') }}" class="grid grid-cols-1 md:grid-cols-[1fr_auto] gap-4 items-start">
            @csrf
            <x-field name="email" label="E-mail" type="email" icon="mail" placeholder="your@email.com" autocomplete="email" required autofocus />
            <x-button size="lg" icon="mail" class="md:mt-[21px]">Send Link</x-button>
        </form>
    </x-panel>

    <x-panel title="I have a Recovery Key" icon="key-round">
        <p class="text-xs mb-4">No email access? Use Account Recovery Key to set a new password. Each key is valid once.</p>
        <form method="POST" action="{{ route('password.recovery-key') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @csrf
            <x-field name="account" label="Account Name" icon="user" autocomplete="username" required />
            <x-field name="recovery_key" label="Recovery Key" icon="key-round" placeholder="XXXXX-XXXXX-XXXXX-XXXXX" autocomplete="off" required />
            <x-field name="password" label="New Password" type="password" icon="lock" autocomplete="new-password" strength required />
            <x-field name="password_confirmation" label="Repeat New Password" type="password" icon="lock" autocomplete="new-password" required />
            <div class="md:col-span-2 flex justify-center">
                <x-button size="lg" icon="key-round">Swap Password</x-button>
            </div>
        </form>
    </x-panel>

    <x-panel title="No email or Recovery Key" icon="shield-question">
        <p class="text-xs mb-3">You lost access to the email and don't have Recovery Key? Open a recovery request: the staff checks the evidence that the account is yours and responds in the email you report.</p>
        <x-button :href="route('support.recovery')" variant="secondary" icon="life-buoy">Ask the staff for recovery</x-button>
    </x-panel>
@endsection
