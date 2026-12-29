@extends('layouts.app')

@section('title', 'New password')

@section('content')
    <x-panel title="Set new password" icon="lock">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" label="E-mail" type="email" icon="mail" :value="$email" autocomplete="email" required />
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="password" label="New password" type="password" icon="lock" placeholder="8 characters minimum" autocomplete="new-password" strength required />
                <x-field name="password_confirmation" label="Confirm new password" type="password" icon="lock" placeholder="Repeat new password" autocomplete="new-password" required />
            </div>
            <div class="flex justify-center">
                <x-button size="lg" icon="key-round">Reset Password</x-button>
            </div>
        </form>
    </x-panel>
@endsection
