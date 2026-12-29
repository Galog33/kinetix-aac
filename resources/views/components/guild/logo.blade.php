@props(['name', 'size' => null, 'src' => null, 'emblem' => 0])
@php
    $field = App\Support\GuildEmblem::field((int) $emblem);
    $symbol = App\Support\GuildEmblem::symbol((int) $emblem);
@endphp
{{--
    Props:
    name: nome da guilda (sem logo, o escudo mostra a inicial)
    size: classe de tamanho extra, ex.: gd-logo-lg
    src: URL do logo enviado pela guilda (GuildProfile::logoUrl); null = escudo padrão
    emblem: emblema feito no jogo (número de guilds.emblem no Kinetix; 0 = sem emblema)

    <x-guild.logo :name="$guild->name" size="gd-logo-lg" />
    <x-guild.logo :name="$g->name" :src="$g->logo" />
    <x-guild.logo :name="$g->name" :emblem="$g->emblem" />
--}}
@if ($src)
    <img src="{{ $src }}" alt="" aria-hidden="true" width="64" height="64" loading="lazy" {{ $attributes->class(['gd-logo', 'gd-logo-img', $size]) }}>
@elseif ($field)
    <span aria-hidden="true" {{ $attributes->class(['gd-logo', 'gd-emblem', $size])->merge(['style' => $field['ground']]) }}><span class="gd-pattern" style="{{ $field['pattern'] }}"></span>@if ($symbol)<span class="{{ $symbol['class'] }}" style="{{ $symbol['style'] }}"></span>@endif</span>
@else
    <span aria-hidden="true" {{ $attributes->class(['gd-logo', $size]) }}>{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
@endif
