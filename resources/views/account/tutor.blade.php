@extends('layouts.app')

@section('title', 'Candidatura a Tutor')

@section('content')
    <x-panel title="Candidatura a Tutor" icon="graduation-cap">
        <x-status />
        <x-back-link :href="route('support')" class="mb-3">Back to support</x-back-link>
        <p class="text-xs">Tutors help newcomers on the Help channel, explain the rules and warn the staff about problems. They have no power to punish: the job is to guide.</p>
        <x-table variant="info" class="mt-3">
            <tr><th>Character</th><td>Level {{ $minLevel }} or more</td></tr>
            <tr><th>Account</th><td>Created there are at least {{ $minDays }} days, no recent punishment</td></tr>
            <tr><th>Postura</th><td>Patience, education and good Portuguese</td></tr>
        </x-table>
    </x-panel>

    @if ($application && $application->status !== 'rejected')
        <x-panel title="Your candidacy" icon="clipboard-list">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <x-badge :variant="$application->statusVariant()" soft>{{ \App\Models\TutorApplication::STATUSES[$application->status] }}</x-badge>
                <span>{{ $application->character_name }} · sent in <x-date :value="$application->created_at" format="date" /></span>
            </div>
            @if ($application->note)
                <x-alert type="info" class="mt-3">Staff message: {{ $application->note }}</x-alert>
            @elseif ($application->status === 'pending')
                <p class="mt-2 text-[11px] text-muted">You don't have to open a ticket.</p>
            @endif
        </x-panel>
    @else
        <x-panel title="Send application" icon="send">
            @if ($application)
                <x-alert type="warning" class="mb-3">Your previous application was refused{{ $application->note ? ': '.$application->note : '.' }} You can send it again.</x-alert>
            @endif
            @if ($characters->isEmpty())
                <x-alert type="info">You still do not have a character with level {{ $minLevel }}. Come back when you have one!</x-alert>
            @else
                <form method="POST" action="{{ route('account.tutor.apply') }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <x-form-select name="character_name" label="Character" icon="user" mark="required" required :options="$characters->all()" placeholder="Select..." />
                        <x-field name="hours_per_week" type="number" label="Hours per week" icon="clock" mark="required" min="1" max="80" required />
                        <x-field name="languages" label="Languages" icon="languages" mark="required" maxlength="100" required placeholder="Portuguese, Spanish..." />
                    </div>
                    <x-textarea name="experience" label="Experience" mark="required" rows="4" minlength="30" maxlength="2000" required
                        placeholder="How long have you been playing, whether you've been tutor or moderator in another game..." />
                    <x-textarea name="motivation" label="Why do you want to tutor?" mark="required" rows="4" minlength="30" maxlength="2000" required />
                    <div class="flex justify-end border-t border-line pt-3">
                        <x-button icon="send">Send application</x-button>
                    </div>
                </form>
            @endif
        </x-panel>
    @endif
@endsection
