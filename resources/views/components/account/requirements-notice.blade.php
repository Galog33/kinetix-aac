@props(['requirements'])
{{--
    Aviso de pendências pedidas pela equipe, na área da conta. Sem pendências, não mostra nada.

    Props:
    requirements: coleção de App\Models\AccountRequirement pendentes da conta

    <x-account.requirements-notice :requirements="$pendingRequirements" />
--}}
@if ($requirements->isNotEmpty())
    @php($overdue = $requirements->contains(fn ($r) => $r->isOverdue()))
    <x-alert :type="$overdue ? 'error' : 'warning'" icon="list-checks"
        :title="$requirements->count() === 1 ? 'You have 1 to-do in the account' : 'You got it. '.$requirements->count().' to-dos in account'" {{ $attributes->class('mb-4') }}>
        <ul class="list-disc pl-4">
            @foreach ($requirements as $requirement)
                <li>{{ $requirement->typeLabel() }}@if ($requirement->player_name): {{ $requirement->player_name }}@endif
                    <span class="text-[10px]">(@if ($requirement->isOverdue()){{ 'deadline expired' }}@else{{ 'until' }} <x-date :value="$requirement->due_at" />@endif)</span></li>
            @endforeach
        </ul>
        <p class="mt-2"><x-button size="sm" icon="list-checks" :href="route('account.requirements')">Solve To-dos</x-button></p>
    </x-alert>
@endif
