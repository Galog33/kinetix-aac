@props(['rates'])
{{--
    Props:
    rates: rates do mundo, como vêm de KinetixConfig::rates()

    Tabelas de experiência por level e das outras rates de um mundo (página do mundo e Info do Servidor).

    <x-world.rates :rates="$world['rates']" />
--}}
@php $mult = fn (float $v) => \App\Support\ServerInfo::multiplier($v); @endphp
<div {{ $attributes }}>
    <div class="grid items-start gap-3 md:grid-cols-2">
        <x-table>
            <thead><tr><th>Level</th><th class="text-right">{{ __('Experiência') }}</th></tr></thead>
            <tbody>
                @foreach ($rates['stages'] as $stage)
                    <tr><td>{{ $stage['to'] === null ? __(':level ou mais', ['level' => $stage['from']]) : __(':from a :to', ['from' => $stage['from'], 'to' => $stage['to']]) }}</td><td class="text-right font-semibold">{{ $mult($stage['multiplier']) }}</td></tr>
                @endforeach
            </tbody>
        </x-table>
        <x-table>
            <thead><tr><th>Rate</th><th class="text-right">{{ __('Multiplicador') }}</th></tr></thead>
            <tbody>@foreach ($rates['others'] as $label => $value)<tr><td>{{ __($label) }}</td><td class="text-right font-semibold">{{ $mult($value) }}</td></tr>@endforeach</tbody>
        </x-table>
    </div>
    @if ($rates['beginners'])
        <p class="mt-2 text-xs">{{ __('Bônus de experiência para iniciantes:') }} <strong>+100%</strong> {{ __('nos levels 1 e 2, diminuindo a cada level até acabar no 50.') }}</p>
    @endif
</div>
