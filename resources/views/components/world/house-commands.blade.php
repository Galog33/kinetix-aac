{{--
    Comandos ditos no jogo por quem tem uma casa (Info do Servidor). Não tem props.

    <x-world.house-commands />
--}}
<x-table>
    <thead><tr><th>{{ __('Comando') }}</th><th>{{ __('Descrição') }}</th></tr></thead>
    <tbody>
        <tr><td class="font-mono"><x-copy value='aleta sio' label="{{ __('Copiar comando') }}" /></td><td>{{ __('Abre a lista de convidados da casa') }}</td></tr>
        <tr><td class="font-mono"><x-copy value='aleta som' label="{{ __('Copiar comando') }}" /></td><td>{{ __('Abre a lista de sub-donos da casa') }}</td></tr>
        <tr><td class="font-mono"><x-copy value='aleta grav' label="{{ __('Copiar comando') }}" /></td><td>{{ __('Abre a lista de quem pode abrir a porta em frente') }}</td></tr>
        <tr><td class="font-mono"><x-copy value='alana sio "nome"' label="{{ __('Copiar comando') }}" /></td><td>{{ __('Expulsa um jogador da casa') }}</td></tr>
        <tr><td class="font-mono"><x-copy value='alana sio' label="{{ __('Copiar comando') }}" /></td><td>{{ __('Sai da casa') }}</td></tr>
    </tbody>
</x-table>
