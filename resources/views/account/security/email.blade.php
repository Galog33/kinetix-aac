@extends('layouts.app')

@section('title', 'Change Email')

@section('content')
    <x-panel title="Change Email" icon="mail">
        <x-status />
        <x-back-link :href="route('account.manage')" class="mb-3">Back to Manage Account</x-back-link>

        <x-card class="mb-4 text-[11px]">Current e-mail: <strong>{{ auth()->user()->email }}</strong>. The new email will be used to sign into the website and client and to recover the account.</x-card>

        <form method="POST" action="{{ route('account.email.update') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="email" label="New email" type="email" icon="mail" autocomplete="email" required autofocus />
                <x-field name="email_confirmation" label="Confirm New Email" type="email" icon="mail" autocomplete="off" required />
            </div>
            <x-field name="password" label="Account password" type="password" icon="lock" autocomplete="current-password" required />
            <div class="flex justify-center"><x-button size="lg" icon="mail">Change Email</x-button></div>
        </form>
    </x-panel>
@endsection
