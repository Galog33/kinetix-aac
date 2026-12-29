@extends('layouts.admin')

@section('title', $code->code)

@php
    $tz = config('app.timezone');
    $maxDay = max(1, $daily->max() ?? 0);
@endphp

@section('header')
    <x-admin.page-header :title="$code->code" :crumbs="['Financeiro' => null, 'Codes' => route('admin.codes')]" :description="$code->note">
        <x-slot:badges><x-badge :variant="$code->statusVariant()" soft>{{ $code->statusLabel() }}</x-badge></x-slot:badges>
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="copy" type="button" :data-copy-text="$code->code">Copy Code</x-button>
            @if ($code->status() !== 'expired')
                <form method="POST" action="{{ route('admin.codes.disable', $code) }}" data-confirm="Disable code {{ $code->code }}? Users who have redeemed it retain their reward.">
                    @csrf
                    <x-button variant="danger" size="sm" icon="ban">Disable</x-button>
                </form>
            @endif
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="gift">{{ $code->describe() }}</x-admin.meta>
            <x-admin.meta icon="users"><strong>{{ $code->uses }}</strong> of {{ $code->max_uses }} usos</x-admin.meta>
            <x-admin.meta icon="calendar">{{ $code->expires_at ? 'Valid to '.$code->expires_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') : 'Not expiring' }}</x-admin.meta>
            <x-admin.meta icon="clock">Created in <x-date :value="$code->created_at" format="date" /> por {{ $code->creator?->name ?? 'server command' }}</x-admin.meta>
            @if ($code->batch)
                <x-admin.meta icon="layers"><a href="{{ route('admin.codes', ['batch' => $code->batch]) }}" class="rt-link">Lote de {{ $batchSize }} codes</a></x-admin.meta>
            @endif
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
    <div class="min-w-0 space-y-4">
    <x-admin.card title="Uso" icon="chart-column">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <x-stat label="Resgates">{{ $code->uses }} of {{ $code->max_uses }}</x-stat>
            <x-stat label="Sobram">{{ max(0, $code->max_uses - $code->uses) }}</x-stat>
            <x-stat label="Last redemption">{{ $redemptions->first() ? Illuminate\Support\Carbon::parse($redemptions->first()->created_at)->locale('en')->diffForHumans() : '—' }}</x-stat>
        </div>
        <x-progress :value="$code->uses" :max="max(1, $code->max_uses)" class="mt-3" />
        @if ($daily->count() > 1)
            <p class="mb-1 mt-3 text-[11px] font-semibold text-muted">Rescues per day</p>
            <div class="rt-admin-daybars" role="img" aria-label="Rescues per day">
                @foreach ($daily as $day => $total)
                    <span title="{{ Illuminate\Support\Carbon::parse($day)->format('d/m') }}: {{ $total }} {{ $total === 1 ? 'resgate' : 'resgates' }}" style="height: {{ max(4, round($total / $maxDay * 100)) }}%"></span>
                @endforeach
            </div>
        @endif
    </x-admin.card>

    <x-admin.card title="Quem resgatou" icon="check-check" flush>
        @if ($redemptions->isEmpty())
            <x-admin.empty icon="ticket">No one's used this code yet.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Account</th><th>Date</th><th>Pedido</th></tr></thead>
                <tbody>
                    @foreach ($redemptions as $r)
                        <tr>
                            <td><a href="{{ route('admin.players.show', $r->account_id) }}" class="rt-link">{{ $accounts[$r->account_id] ?? '#'.$r->account_id }}</a></td>
                            <td class="whitespace-nowrap"><x-date :value="$r->created_at" /></td>
                            <td>
                                @if ($r->shop_order_id)
                                    @can('payments.view')<a href="{{ route('admin.payments.show', $r->shop_order_id) }}" class="rt-link">#{{ $r->shop_order_id }}</a>@else#{{ $r->shop_order_id }}@endcan
                                @else — @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>
    </div>

    <x-admin.card title="Edit" icon="pencil" class="self-start">
        <form method="POST" action="{{ route('admin.codes.update', $code) }}" class="space-y-3">
            @csrf
            <x-field name="max_uses" type="number" label="Usos no total" :value="$code->max_uses" :min="max(1, $code->uses)" max="100000" mark="required" required
                :hint="$code->uses ? 'It\'s already been used '.$code->uses.' '.($code->uses === 1 ? 'vez' : 'vezes').'I can\'t put it any less.' : 'Different accounts.'" />
            <x-field name="expires_at" type="date" label="Valid to" :value="$code->expires_at?->setTimezone($tz)->format('Y-m-d')" mark="optional"
                hint="Empty = does not expire. A future date reactivates a deactivated code." />
            <x-field name="note" label="Annotation" :value="$code->note" maxlength="255" mark="optional" />
            <p class="text-[11px] text-muted">The prize ({{ $code->describe() }}) does not change: create another code for a different prize.</p>
            <x-button variant="success" icon="save" block>Save</x-button>
        </form>
    </x-admin.card>
    </div>
@endsection
