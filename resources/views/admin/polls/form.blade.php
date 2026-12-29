@extends('layouts.admin')

@section('title', $poll->exists ? __('Editar enquete') : __('Nova enquete'))

@php
    $local = fn ($date) => $date?->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i');
    $crumbs = [__('Conteúdo') => null, __('Enquetes') => route('admin.polls')] + ($poll->exists ? [$poll->title => route('admin.polls.show', $poll)] : []);
@endphp

@section('header')
    <x-admin.page-header :title="$poll->exists ? __('Editar enquete') : __('Nova enquete')" :crumbs="$crumbs"
        description="{{ __('Escolha como se vota, quem pode votar e quando o resultado aparece no site.') }}" />
@endsection

@section('content')
    <form method="POST" action="{{ $poll->exists ? route('admin.polls.update', $poll) : route('admin.polls.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @if ($poll->exists) @method('PUT') @endif

        <x-admin.card title="{{ __('Tipo de votação') }}" icon="list-checks">
            @if ($optionsLocked)
                {{-- Não vai no envio (desativado), só informa o tipo para os campos condicionais (data-show-if). --}}
                <input type="hidden" name="type" value="{{ $poll->type }}" disabled>
                <p class="text-xs"><strong>{{ $poll->typeLabel() }}</strong> · {{ $poll->votingHint() }}</p>
                <x-alert type="info" class="mt-2">{{ __('A enquete já tem votos, então o tipo de votação não pode mais mudar.') }}</x-alert>
            @else
                <fieldset>
                    <legend class="sr-only">{{ __('Tipo de votação') }}</legend>
                    <div class="grid grid-cols-1 gap-2 md:grid-cols-2 2xl:grid-cols-4">
                        <x-form.choice name="type" value="single" icon="circle-dot" title="{{ __('Escolha única') }}"
                            description="{{ __('Cada conta escolhe uma opção. Bom para sim/não e decisões diretas.') }}" :checked="$poll->type === 'single'" />
                        <x-form.choice name="type" value="multiple" icon="list-checks" title="{{ __('Múltipla escolha') }}"
                            description="{{ __('Cada conta marca várias opções, com ou sem limite. Bom para listas de desejos.') }}" :checked="$poll->type === 'multiple'" />
                        <x-form.choice name="type" value="ranked" icon="list-ordered" :title="__('Ranking')"
                            description="{{ __('Cada conta ordena as opções; vence quem tem apoio da maioria, por eliminação.') }}" :checked="$poll->type === 'ranked'" />
                        <x-form.choice name="type" value="quiz" icon="graduation-cap" :title="__('Quiz')"
                            description="{{ __('Uma resposta certa; quem responde vê se acertou e a explicação. Bom para eventos.') }}" :checked="$poll->type === 'quiz'" />
                    </div>
                    <x-form.error name="type" />
                </fieldset>
                <div class="mt-3 max-w-xs" data-show-if="type=multiple">
                    <x-field name="max_choices" type="number" label="{{ __('Máximo de escolhas por conta') }}" :value="$poll->max_choices" min="2" max="10" mark="optional"
                        hint="{{ __('Vazio = pode marcar quantas quiser.') }}" />
                </div>
            @endif
        </x-admin.card>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
            <x-admin.card :title="__('Pergunta')" icon="vote">
                <div class="space-y-3">
                    <x-field name="title" label="{{ __('Título') }}" :value="$poll->title" maxlength="120" mark="required" required />
                    <x-textarea name="description" label="{{ __('Descrição') }}" :value="$poll->description" rows="3" maxlength="2000" mark="optional"
                        hint="{{ __('Explique o que está sendo votado.') }}" />
                    @if ($optionsLocked)
                        <div>
                            <x-form.label>{{ __('Opções') }}</x-form.label>
                            <ol class="list-decimal space-y-0.5 pl-5 text-xs">
                                @foreach ($poll->options as $option)
                                    <li>
                                        {{ $option->text }}
                                        @if ($option->image_path)<x-badge variant="info" soft icon="image">{{ __('imagem') }}</x-badge>@endif
                                        @if ($option->description)<span class="block text-[11px] text-muted">{{ $option->description }}</span>@endif
                                    </li>
                                @endforeach
                            </ol>
                            <x-alert type="info" class="mt-2">{{ __('A enquete já tem votos, então as opções não podem mais mudar.') }}</x-alert>
                        </div>
                    @else
                        <x-form.option-list name="options" label="{{ __('Opções') }}" :values="$options" :max="10" mark="required" details
                            correct-name="correct_option" correct-show-if="type=quiz"
                            hint="{{ __('De 2 a 10 opções, com até 160 caracteres cada. Imagem e descrição são opcionais: com imagem em alguma opção, o site mostra as opções em cartões. Imagens JPG, PNG, GIF ou WebP de até 2 MB. Enter cria a próxima; colar uma lista cria uma opção por linha.') }}" />
                    @endif
                    <div data-show-if="type=quiz">
                        <x-textarea name="explanation" label="{{ __('Explicação da resposta') }}" :value="$poll->explanation" rows="3" maxlength="2000" mark="optional"
                            hint="{{ __('Aparece depois que a pessoa responde (e para todos quando o quiz termina).') }}" />
                    </div>
                </div>
            </x-admin.card>

            <div class="space-y-4">
                <x-admin.card title="{{ __('Período') }}" icon="calendar-clock">
                    <div class="space-y-3">
                        <x-field name="starts_at" type="datetime-local" label="{{ __('Início') }}" :value="$local($poll->starts_at)"
                            hint="{{ __('Vazio = agora. Uma data futura deixa a enquete agendada.') }}" />
                        <div>
                            <x-field name="ends_at" type="datetime-local" label="{{ __('Fim') }}" :value="$local($poll->ends_at)" mark="required" required />
                            <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                <span class="text-[10px] text-muted">{{ __('Duração:') }}</span>
                                @foreach ([1 => __('1 dia'), 3 => __('3 dias'), 7 => __('7 dias'), 14 => __('14 dias'), 30 => __('30 dias')] as $days => $label)
                                    <button type="button" class="rt-admin-chip" data-date-add="{{ $days }}" data-date-from="starts_at" data-date-to="ends_at" data-date-now="{{ $local(now()) }}">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card :title="__('Quem vota')" icon="shield-check">
                    <div class="space-y-3">
                        <x-field name="min_level" type="number" label="{{ __('Level mínimo') }}" :value="$poll->min_level" min="0" max="5000"
                            hint="{{ __('Algum personagem da conta precisa ter esse level. 0 = sem exigência.') }}" />
                        <x-field name="min_account_days" type="number" label="{{ __('Idade mínima da conta (dias)') }}" :value="$poll->min_account_days" min="0" max="3650"
                            hint="{{ __('Evita contas criadas só para votar. 0 = sem exigência.') }}" />
                        <x-checkbox name="vip_only" unchecked="0" :checked="old('vip_only', $poll->vip_only)" hint="{{ __('Só contas com dias de VIP ativos.') }}">{{ __('Apenas contas VIP') }}</x-checkbox>
                    </div>
                </x-admin.card>

                <x-admin.card :title="__('Engajamento')" icon="sparkles">
                    <div class="space-y-3">
                        <x-checkbox name="featured" unchecked="0" :checked="old('featured', $poll->featured)"
                            hint="{{ __('Aparece no topo da página inicial e como aviso na tela de login do client enquanto estiver aberta.') }}">{{ __('Enquete em destaque') }}</x-checkbox>
                        <x-field name="reward_coins" type="number" label="{{ __('Recompensa por votar (coins)') }}" :value="$poll->reward_coins ?: 0" min="0" max="1000"
                            hint="{{ __('Coins não transferíveis, creditadas no primeiro voto de cada conta. 0 = sem recompensa.') }}" />
                        <div data-show-if="type=quiz">
                            <x-checkbox name="reward_correct_only" unchecked="0" :checked="old('reward_correct_only', $poll->reward_correct_only)">{{ __('Só para quem acertar') }}</x-checkbox>
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card title="{{ __('Resultado e voto') }}" icon="eye">
                    <div class="space-y-3">
                        <x-form-select name="results_visibility" label="{{ __('Mostrar o resultado no site') }}" :options="$poll::RESULTS" :selected="$poll->results_visibility"
                            hint="{{ __('Esconder até o fim evita que o resultado parcial influencie quem ainda vai votar.') }}" />
                        <div data-show-if="type=single,multiple,ranked">
                            <x-checkbox name="allow_vote_change" unchecked="0" :checked="old('allow_vote_change', $poll->allow_vote_change)"
                                hint="{{ __('Enquanto a enquete estiver aberta. No quiz não dá para trocar.') }}">{{ __('Permitir trocar o voto') }}</x-checkbox>
                        </div>
                    </div>
                </x-admin.card>
            </div>
        </div>

        <div class="rt-admin-savebar">
            <x-button variant="success" icon="save">{{ $poll->exists ? __('Salvar alterações') : __('Criar enquete') }}</x-button>
            <x-button variant="secondary" :href="$poll->exists ? route('admin.polls.show', $poll) : route('admin.polls')">{{ __('Cancelar') }}</x-button>
        </div>
    </form>
@endsection
