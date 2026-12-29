@props(['account' => null, 'threshold' => null])
{{--
    Formulário de ajuste manual de coins (POST admin.coins.adjust). Com uma conta, o campo Conta some.
    Sem conta, ao sair do campo Conta o saldo dela aparece embaixo (admin.coins.lookup), para conferir antes de aplicar.
    Só para quem tem a permissão coins.manage.

    Props:
    account: App\Models\Canary\Account já escolhida (opcional)
    threshold: a partir de quantas coins o ajuste vira pedido de aprovação (padrão: ot.admin.coins_approval_threshold; 0 = nunca)

    <x-admin.coin-adjust-form />
    <x-admin.coin-adjust-form :account="$account" />
--}}
@php
    $threshold ??= (int) config('ot.admin.coins_approval_threshold');
    $thresholdLabel = App\Support\DisplayNumber::format($threshold);
@endphp
<form method="POST" action="{{ route('admin.coins.adjust') }}" {{ $attributes->class('space-y-3') }}
    data-confirm="{{ $threshold > 0 ? "Confirmar o ajuste de coins? Abaixo de {$thresholdLabel} ele vale na hora; a partir disso vira um pedido que outra pessoa da equipe precisa aprovar." : 'Confirm the adjustment of coins? It is worth on time and stays in the audit log.' }}">
    @csrf
    @if ($account)
        <input type="hidden" name="account" value="{{ $account->id }}">
    @else
        <x-field name="account" label="Account" icon="user" maxlength="255" mark="required" required hint="Exact account number, name, or email address."
            data-coin-lookup="{{ route('admin.coins.lookup') }}" data-coin-lookup-target="#coin-lookup-result" autocomplete="off" />
        <p id="coin-lookup-result" class="-mt-2 text-[11px]" aria-live="polite" hidden></p>
    @endif
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <x-form-select name="operation" label="Operation" :options="['add' => 'Dar coins', 'remove' => 'Tirar coins']" selected="add" />
        <x-field name="amount" type="number" label="Quantity" min="1" max="1000000" mark="required" required
            :hint="$threshold > 0 ? 'A partir de '.$thresholdLabel.'Someone else approves.' : null" />
    </div>
    <x-form-select name="column" label="Coin type" :options="['coins_transferable' => 'Transferable', 'coins' => 'Non-transferable']" selected="coins_transferable" />
    <x-field name="reason" label="Reason" maxlength="200" mark="required" required hint="It's in the coins statement of the account and the audit log." />
    <x-button variant="success" icon="coins" block>Aplicar ajuste</x-button>
</form>
