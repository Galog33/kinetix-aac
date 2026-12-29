@extends('layouts.admin')

@section('title', $poll->exists ? 'Edit poll' : 'New poll')

@php
    $local = fn ($date) => $date?->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i');
    $crumbs = ['Content' => null, 'Enquetes' => route('admin.polls')] + ($poll->exists ? [$poll->title => route('admin.polls.show', $poll)] : []);
@endphp

@section('header')
    <x-admin.page-header :title="$poll->exists ? 'Edit poll' : 'New poll'" :crumbs="$crumbs"
        description="Choose how to vote, who can vote and when the result appears on the site." />
@endsection

@section('content')
    <form method="POST" action="{{ $poll->exists ? route('admin.polls.update', $poll) : route('admin.polls.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @if ($poll->exists) @method('PUT') @endif

        <x-admin.card title="Type of vote" icon="list-checks">
            @if ($optionsLocked)
                {{-- Não vai no envio (desativado), só informa o tipo para os campos condicionais (data-show-if). --}}
                <input type="hidden" name="type" value="{{ $poll->type }}" disabled>
                <p class="text-xs"><strong>{{ $poll->typeLabel() }}</strong> · {{ $poll->votingHint() }}</p>
                <x-alert type="info" class="mt-2">The poll already has votes, so the type of vote can no longer change.</x-alert>
            @else
                <fieldset>
                    <legend class="sr-only">Type of vote</legend>
                    <div class="grid grid-cols-1 gap-2 md:grid-cols-2 2xl:grid-cols-4">
                        <x-form.choice name="type" value="single" icon="circle-dot" title="Unique choice"
                            description="Each account chooses an option. Good for yes/no and direct decisions." :checked="$poll->type === 'single'" />
                        <x-form.choice name="type" value="multiple" icon="list-checks" title="Multiple Choice"
                            description="Each account marks several options, with or without limit. Good for wishlists." :checked="$poll->type === 'multiple'" />
                        <x-form.choice name="type" value="ranked" icon="list-ordered" title="Ranking"
                            description="Each account orders the options; wins who has majority support, by deletion." :checked="$poll->type === 'ranked'" />
                        <x-form.choice name="type" value="quiz" icon="graduation-cap" title="Quiz"
                            description="A certain answer; the respondent sees if it is right and the explanation. Good for events." :checked="$poll->type === 'quiz'" />
                    </div>
                    <x-form.error name="type" />
                </fieldset>
                <div class="mt-3 max-w-xs" data-show-if="type=multiple">
                    <x-field name="max_choices" type="number" label="Maximum choices on account" :value="$poll->max_choices" min="2" max="10" mark="optional"
                        hint="Empty = you can score as many as you want." />
                </div>
            @endif
        </x-admin.card>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
            <x-admin.card title="Pergunta" icon="vote">
                <div class="space-y-3">
                    <x-field name="title" label="Title" :value="$poll->title" maxlength="120" mark="required" required />
                    <x-textarea name="description" label="Description" :value="$poll->description" rows="3" maxlength="2000" mark="optional"
                        hint="Explain what's being voted for." />
                    @if ($optionsLocked)
                        <div>
                            <x-form.label>Options</x-form.label>
                            <ol class="list-decimal space-y-0.5 pl-5 text-xs">
                                @foreach ($poll->options as $option)
                                    <li>
                                        {{ $option->text }}
                                        @if ($option->image_path)<x-badge variant="info" soft icon="image">image</x-badge>@endif
                                        @if ($option->description)<span class="block text-[11px] text-muted">{{ $option->description }}</span>@endif
                                    </li>
                                @endforeach
                            </ol>
                            <x-alert type="info" class="mt-2">The poll already has votes, so the options can't change anymore.</x-alert>
                        </div>
                    @else
                        <x-form.option-list name="options" label="Options" :values="$options" :max="10" mark="required" details
                            correct-name="correct_option" correct-show-if="type=quiz"
                            hint="From 2 to 10 options, with up to 160 characters each. Image and description are optional: with image in some option, the site shows the options on cards. JPG, PNG, GIF or WebP images up to 2 MB. Enter creates the next one; paste a list creates an option per line." />
                    @endif
                    <div data-show-if="type=quiz">
                        <x-textarea name="explanation" label="Explanation of the answer" :value="$poll->explanation" rows="3" maxlength="2000" mark="optional"
                            hint="It appears after the person responds (and for everyone when the quiz ends)." />
                    </div>
                </div>
            </x-admin.card>

            <div class="space-y-4">
                <x-admin.card title="Period" icon="calendar-clock">
                    <div class="space-y-3">
                        <x-field name="starts_at" type="datetime-local" label="Start" :value="$local($poll->starts_at)"
                            hint="Empty = now. A future date leaves the poll scheduled." />
                        <div>
                            <x-field name="ends_at" type="datetime-local" label="The End" :value="$local($poll->ends_at)" mark="required" required />
                            <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                <span class="text-[10px] text-muted">Duration:</span>
                                @foreach ([1 => '1 day', 3 => '3 days', 7 => '7 days', 14 => '14 days', 30 => '30 days'] as $days => $label)
                                    <button type="button" class="rt-admin-chip" data-date-add="{{ $days }}" data-date-from="starts_at" data-date-to="ends_at" data-date-now="{{ $local(now()) }}">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card title="Quem vota" icon="shield-check">
                    <div class="space-y-3">
                        <x-field name="min_level" type="number" label="Minimum Level" :value="$poll->min_level" min="0" max="5000"
                            hint="Some account character needs to have this level. 0 = no requirement." />
                        <x-field name="min_account_days" type="number" label="Minimum account age (days)" :value="$poll->min_account_days" min="0" max="3650"
                            hint="Avoids accounts created just to vote. 0 = no demand." />
                        <x-checkbox name="vip_only" unchecked="0" :checked="old('vip_only', $poll->vip_only)" hint="You only have active VIP days.">VIP accounts only</x-checkbox>
                    </div>
                </x-admin.card>

                <x-admin.card title="Engajamento" icon="sparkles">
                    <div class="space-y-3">
                        <x-checkbox name="featured" unchecked="0" :checked="old('featured', $poll->featured)"
                            hint="It appears at the top of the home page and as a warning on the client login screen while it is open.">Featured poll</x-checkbox>
                        <x-field name="reward_coins" type="number" label="Reward for voting (coins)" :value="$poll->reward_coins ?: 0" min="0" max="1000"
                            hint="Non-transferable Coins credited to the first vote of each account. 0 = no reward." />
                        <div data-show-if="type=quiz">
                            <x-checkbox name="reward_correct_only" unchecked="0" :checked="old('reward_correct_only', $poll->reward_correct_only)">Only for the one who gets it right</x-checkbox>
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card title="Result and vote" icon="eye">
                    <div class="space-y-3">
                        <x-form-select name="results_visibility" label="Show result on site" :options="$poll::RESULTS" :selected="$poll->results_visibility"
                            hint="Hiding to the end prevents the partial result from influencing who is still going to vote." />
                        <div data-show-if="type=single,multiple,ranked">
                            <x-checkbox name="allow_vote_change" unchecked="0" :checked="old('allow_vote_change', $poll->allow_vote_change)"
                                hint="As long as the poll's open, you can't change the quiz.">Allow to change the vote</x-checkbox>
                        </div>
                    </div>
                </x-admin.card>
            </div>
        </div>

        <div class="rt-admin-savebar">
            <x-button variant="success" icon="save">{{ $poll->exists ? 'Save Changes' : 'Create poll' }}</x-button>
            <x-button variant="secondary" :href="$poll->exists ? route('admin.polls.show', $poll) : route('admin.polls')">Cancel</x-button>
        </div>
    </form>
@endsection
