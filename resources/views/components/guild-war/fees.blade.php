@props(['war'])
{{--
    Props:
    war: guerra do Kinetix (App\Support\GuildWars::list: name1, name2, fee1, fee2, comment)

    O que cada guilda pôs em jogo e o comentário da guerra.

    <x-guild-war.fees :war="$war" />
--}}
<div {{ $attributes }}>
    <p>{{ __('Taxas:') }} {{ $war->name1 }} <x-gold :value="$war->fee1" /> · {{ $war->name2 }} <x-gold :value="$war->fee2" /></p>
    @if (trim((string) $war->comment) !== '')<p class="break-words italic">“{{ $war->comment }}”</p>@endif
</div>
