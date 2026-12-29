@extends('layouts.app')

@section('title', 'Create Account')

@section('content')
    <x-panel title="Create Account" icon="user-plus">
        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="name" label="Account Name" icon="user" placeholder="Letters and numbers" hint="From 3 to 32 characters, just letters and numbers." autocomplete="username" minlength="3" maxlength="32" required autofocus />
                <x-field name="email" label="E-mail" type="email" icon="mail" placeholder="your@email.com" autocomplete="email" required />
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="password" label="Password" type="password" icon="lock" placeholder="8 characters minimum" autocomplete="new-password" strength required />
                <x-field name="password_confirmation" label="Confirm Password" type="password" icon="lock" placeholder="Repeat your password" autocomplete="new-password" required />
            </div>

            <div class="pt-2 border-t border-line space-y-3">
                <x-checkbox name="terms" :checked="old('terms')" required>
                    I read and accept the <a href="{{ route('legal.show', 'rules') }}" target="_blank" class="rt-link">Game Rules</a>, <a href="{{ route('legal.show', 'agreement') }}" target="_blank" class="rt-link">Service Contract</a> and <a href="{{ route('legal.show', 'privacy') }}" target="_blank" class="rt-link">Privacy Policy</a>
                </x-checkbox>
            </div>

            <div class="flex justify-center">
                <x-button size="lg" icon="user-plus">Create account</x-button>
            </div>
        </form>

        <div class="rt-divider"><span>OU</span></div>
        <p class="text-center text-xs">Already have an account? <a href="{{ route('login') }}" class="rt-link font-semibold">Log In</a></p>
    </x-panel>
@endsection
