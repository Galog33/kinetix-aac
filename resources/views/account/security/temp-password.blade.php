@extends('layouts.app')

@section('title', 'Temporary Password')

@section('content')
    <x-panel title="Temporary Password" icon="hourglass">
        <x-status />
        <x-back-link :href="route('account.manage')" class="mb-3">Back to Manage Account</x-back-link>

        <x-card class="mb-4 text-[11px] leading-relaxed">
            Generate a password that works <strong>only in the game client</strong> and expires alone. Use it to enter a computer that is not yours without exposing the account password.
            She doesn't give access to the site, so no one can exchange her email or password with her.
        </x-card>

        @if (session('temp_plain'))
            <div class="mb-4 rounded border-2 border-dashed border-success bg-success-soft p-3 text-center">
                <p class="text-[10px] font-semibold uppercase text-muted">Your temporary password</p>
                <p class="my-1 select-all font-mono text-lg font-bold tracking-widest">{{ session('temp_plain') }}</p>
                <x-button size="sm" type="button" icon="copy" :data-copy-text="session('temp_plain')">Copy</x-button>
            </div>
        @endif

        @if ($temp && $temp->isActive())
            <div class="mng-row mb-4">
                <x-icon name="hourglass" class="w-4 h-4 shrink-0 text-success" />
                <div class="flex-1">
                    <p class="text-xs font-semibold">Temporary password active</p>
                    <p class="text-[10px] text-muted">Exhale <x-date :value="$temp->expires_at" format="relative" /> (<x-date :value="$temp->expires_at" />).
                        {{ $temp->last_used_at ? 'Last use: '.$temp->last_used_at->format('d/m/Y H:i').'.' : 'Not yet used.' }}</p>
                </div>
                <form method="POST" action="{{ route('account.temp-password.revoke') }}">@csrf @method('DELETE')
                    <x-button variant="danger" size="sm">Cancel</x-button>
                </form>
            </div>
        @endif

        <form method="POST" action="{{ route('account.temp-password.issue') }}" class="flex flex-wrap items-end justify-center gap-3">
            @csrf
            <x-form-select name="hours" label="Validade" class="w-40">
                @foreach ($hours as $h)<option value="{{ $h }}" @selected($h === 24)>{{ $h }} {{ $h === 1 ? 'hour' : 'hours' }}</option>@endforeach
            </x-form-select>
            <x-button size="lg" icon="key-round">{{ $temp && $temp->isActive() ? 'Generate new password' : 'Generate temporary password' }}</x-button>
        </form>
        @if ($temp && $temp->isActive())<p class="mt-2 text-center text-[10px] text-muted">Generating a new password invalidates the current one.</p>@endif
    </x-panel>
@endsection
