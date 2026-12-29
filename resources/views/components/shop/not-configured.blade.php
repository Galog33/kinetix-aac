@props(['configured'])
{{--
    Props:
    configured: true quando o Stripe está configurado (aí nada aparece)

    Aviso de loja inativa.

    <x-shop.not-configured :configured="$configured" />
--}}
@unless ($configured)
    <x-alert type="error" icon="file-warning" class="mb-3 text-xs">The store is not yet active: payment by Stripe was not configured on the server.</x-alert>
@endunless
