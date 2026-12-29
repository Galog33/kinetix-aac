@extends('layouts.app')

@section('title', 'Change Password')

@section('content')
    <x-panel title="Change Password" icon="key-round">
        <x-status />
        <x-back-link :href="route('account.manage')" class="mb-3">Back to Manage Account</x-back-link>

        <x-card class="mb-4 text-[11px]">Use a strong password, which you do not use on other sites. By changing the password, the other sessions of the site and client are closed.</x-card>

        <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4">
            @csrf
            <x-field name="current_password" label="Current password" type="password" icon="lock" autocomplete="current-password" required autofocus />
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="password" label="New password" type="password" icon="lock" placeholder="8 characters minimum" autocomplete="new-password" strength required />
                <x-field name="password_confirmation" label="Confirm new password" type="password" icon="lock" placeholder="Repeat new password" autocomplete="new-password" required />
            </div>
            <div class="flex justify-center"><x-button size="lg" icon="key-round">Change Password</x-button></div>
        </form>
    </x-panel>
@endsection
