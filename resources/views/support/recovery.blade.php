@extends('layouts.app')

@section('title', 'Recover Account Access')

@section('content')
    <x-panel title="Recover Account Access" icon="shield-question">
        <p class="mb-3 text-xs">
            Use this order only if you have lost access to the account email and do not have Recovery Key. With email or key,
            is faster to use <a href="{{ route('password.request') }}" class="rt-link">Lost Account?</a>.
        </p>
        <x-alert type="warning" class="mb-4">The staff never asks for your password. False information to take care of someone else gives definitive exclusion.</x-alert>

        <form method="POST" action="{{ route('support.recovery.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="account" label="Registered account or email" icon="user" mark="required" maxlength="64" autocomplete="username" required />
                <x-field name="contact_email" type="email" label="E-mail to contact" icon="mail" mark="required" maxlength="120" required
                    hint="An e-mail that you access today." />
            </div>

            <x-field name="characters" label="Account Characters" icon="users" mark="required" maxlength="200" required
                placeholder="Comma separated names" hint="The more correct names, the easier it is to prove that the account is yours." />

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="created" type="month" label="Month of account creation" icon="calendar" :max="now()->format('Y-m')"
                    hint="Close (a month for more or less)." />
                <x-field name="order_id" type="number" label="Number of a store request" icon="receipt" min="1"
                    hint="It's in the purchase confirmation e-mail." />
            </div>
            <p class="-mt-2 text-[10px] text-muted">Fill in at least one of the two above: in addition to the characters, we need one more piece of evidence.</p>

            <x-textarea name="body" label="Tell me what happened." mark="required" rows="6" minlength="20" maxlength="5000" required
                placeholder="When you lost access, if the account was hacked, what was the old e-mail..." />

            <x-ticket.attach />

            <div class="flex justify-end border-t border-line pt-3">
                <x-button icon="send">Send request</x-button>
            </div>
        </form>
    </x-panel>
@endsection
