{{--
    Quanto a stamina muda a experiência (Info do Servidor). Não tem props.

    <x-world.stamina-effects />
--}}
<x-table>
    <thead><tr><th>{{ __('Faixa de Stamina') }}</th><th>{{ __('Efeito') }}</th></tr></thead>
    <tbody>
        <tr><td>42:00 ~ 39:01</td><td>{{ __('EXP bônus (+50%, só Conta VIP)') }}</td></tr>
        <tr><td>39:00 ~ 14:01</td><td>{{ __('EXP normal') }}</td></tr>
        <tr><td>14:00 ~ 00:00</td><td>{{ __('EXP reduzida (-50%)') }}</td></tr>
    </tbody>
</x-table>
