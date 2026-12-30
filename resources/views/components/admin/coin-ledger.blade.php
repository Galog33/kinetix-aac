@props(['rows', 'showAccount' => true])
{{--
    Extrato de coins (linhas de App\Support\CoinLedger::query()).

    Props:
    rows: linhas do extrato (paginador ou coleção)
    showAccount: mostra a coluna Conta (false na ficha da própria conta)
    A origem (loja, bazaar, equipe, enquete) vira um selo; valores a partir de CoinLedger::LARGE ficam destacados.

    <x-admin.coin-ledger :rows="$ledger" />
    <x-admin.coin-ledger :rows="$ledger" :show-account="false" />
--}}
@if (collect($rows instanceof Illuminate\Contracts\Pagination\Paginator ? $rows->items() : $rows)->isEmpty())
    <x-admin.empty icon="coins">{{ __('Nenhuma movimentação de coins.') }}</x-admin.empty>
@else
    <x-table scroll {{ $attributes->class('min-w-max') }}>
        <thead>
            <tr>
                <th>{{ __('Data') }}</th>
                @if ($showAccount)<th>{{ __('Conta') }}</th>@endif
                <th>{{ __('Descrição') }}</th>
                <th>{{ __('Tipo') }}</th>
                <th class="text-right">{{ __('Valor') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                @php($large = $row->amount >= App\Support\CoinLedger::LARGE)
                <tr @class(['rt-admin-row-alert' => $large]) @if ($large) title="{{ __('Movimentação alta (a partir de :large coins)', ['large' => App\Support\DisplayNumber::format(App\Support\CoinLedger::LARGE)]) }}" @endif>
                    <td class="whitespace-nowrap">{{ $row->timestamp ? Illuminate\Support\Carbon::parse($row->timestamp)->format('d/m/Y H:i') : '—' }}</td>
                    @if ($showAccount)
                        <td><a href="{{ route('admin.players.show', ['account' => $row->account_id, 'tab' => 'coins']) }}" class="rt-link">{{ $row->account_name ?? '#'.$row->account_id }}</a></td>
                    @endif
                    <td class="max-w-md">
                        @php($source = App\Support\CoinLedger::sourceOf($row->description))
                        @if ($source !== 'other')
                            <x-badge :variant="['shop' => 'success', 'bazaar' => 'purple', 'staff' => 'warning', 'poll' => 'info'][$source] ?? 'neutral'" soft class="mr-1">{{ App\Support\CoinLedger::sourceLabels()[$source] }}</x-badge>
                        @endif
                        {{ App\Support\CoinLedger::describe($row->description) }}
                    </td>
                    <td class="whitespace-nowrap text-muted">{{ App\Support\CoinLedger::coinTypes()[$row->coin_type] ?? $row->coin_type }}</td>
                    <td @class(['whitespace-nowrap text-right font-semibold', 'text-success' => $row->type == 1, 'text-danger' => $row->type != 1])>
                        {{ $row->type == 1 ? '+' : '−' }}<x-number :value="$row->amount" />
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
