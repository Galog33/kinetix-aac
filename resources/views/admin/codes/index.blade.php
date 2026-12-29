@extends('layouts.admin')

@section('title', 'Redeal codes')

@php
    $tz = config('app.timezone');
    $format = old('format', 'random');
@endphp

@section('header')
    <x-admin.page-header title="Redeal codes" :crumbs="['Financeiro' => null]" description="Codes that give VIP days and/or coins. The player uses in My account › Game Code.">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="download" :href="route('admin.codes.export', array_filter(['batch' => $batch]))">{{ $batch ? 'Export this batch' : 'Exportar CSV' }}</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Active codes" icon="ticket" :href="route('admin.codes', ['status' => 'active'])" hint="Can still be used"><x-number :value="$stats['active']" /></x-admin.kpi>
        <x-admin.kpi label="They win in 7 days" icon="calendar-clock" hint="Valid assets close to end" :alert="$stats['expiringSoon'] > 0"><x-number :value="$stats['expiringSoon']" /></x-admin.kpi>
        <x-admin.kpi label="Rescues in the month" icon="check-check" :hint="App\Support\DisplayNumber::format($stats['redemptions']).' from the beginning'"><x-number :value="$stats['monthRedemptions']" /></x-admin.kpi>
        <x-admin.kpi label="Prizes given in the month" icon="gift" :hint="App\Support\DisplayNumber::format($stats['monthVipDays']).' VIP days'">
            <x-coin :size="20" /><x-number :value="$stats['monthCoins']" />
        </x-admin.kpi>
    </div>

    @if ($created)
        <x-alert type="success" icon="ticket" title="Write down the created codes">
            <ul class="mt-1 grid grid-cols-1 gap-1 font-mono sm:grid-cols-2 lg:grid-cols-3" id="created-codes">
                @foreach ($created as $c)<li>{{ $c }}</li>@endforeach
            </ul>
            <div class="mt-2 flex flex-wrap gap-2">
                <x-button variant="secondary" size="sm" icon="copy" type="button" data-copy="#created-codes">Copy All</x-button>
                @if ($createdBatch)
                    <x-button variant="secondary" size="sm" icon="download" :href="route('admin.codes.export', ['batch' => $createdBatch])">Download batch spreadsheet</x-button>
                @endif
            </div>
        </x-alert>
    @endif

    @if ($batch)
        <x-alert type="info" icon="layers">
            Showing only one batch of {{ $codes->total() }} Codes created together. <a href="{{ route('admin.codes') }}" class="rt-link">View all codes</a>
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card flush class="min-w-0">
            <x-slot:actions>
                <div class="mr-auto flex flex-wrap gap-1.5">
                    <x-admin.chip :href="route('admin.codes', array_filter(['search' => $search, 'batch' => $batch]))" :active="$filter === ''">All</x-admin.chip>
                    @foreach ($filters as $key => $label)
                        <x-admin.chip :href="route('admin.codes', array_filter(['status' => $key, 'search' => $search, 'batch' => $batch]))" :active="$filter === $key">{{ $label }}</x-admin.chip>
                    @endforeach
                </div>
                <x-search-bar :action="route('admin.codes')" :value="$search" placeholder="Code or annotation" :keep="['status' => $filter, 'batch' => $batch]" />
            </x-slot:actions>

            @if ($codes->isEmpty())
                <x-admin.empty icon="ticket">No code found.</x-admin.empty>
            @else
                <x-table scroll class="min-w-max">
                    <thead><tr><th>Code</th><th>Prize</th><th>Usos</th><th>Validade</th><th>Situation</th></tr></thead>
                    <tbody>
                        @foreach ($codes as $code)
                            @php($daysLeft = $code->expires_at && $code->expires_at->isFuture() ? (int) ceil(now()->diffInDays($code->expires_at)) : null)
                            <tr data-href="{{ route('admin.codes.show', $code) }}" class="cursor-pointer">
                                <td>
                                    <x-copy :value="$code->code" label="Copy Code"><a href="{{ route('admin.codes.show', $code) }}" class="rt-link font-mono font-semibold">{{ $code->code }}</a></x-copy>
                                    <span class="block text-[10px] text-muted">
                                        @if ($code->note){{ $code->note }} · @endif
                                        {{ $code->creator?->name ?? 'Command' }}, <x-date :value="$code->created_at" format="date" />
                                        @if ($code->batch && ! $batch)
                                            · <a href="{{ route('admin.codes', ['batch' => $code->batch]) }}" class="rt-link">lote de {{ $batchSizes[$code->batch] ?? '?' }}</a>
                                        @endif
                                    </span>
                                </td>
                                <td>{{ $code->describe() }}</td>
                                <td class="min-w-28">
                                    <span class="text-xs"><x-number :value="$code->uses" /> / <x-number :value="$code->max_uses" /></span>
                                    <x-progress :value="$code->uses" :max="max(1, $code->max_uses)" class="mt-0.5" />
                                </td>
                                <td @class(['whitespace-nowrap', 'font-semibold text-danger' => $daysLeft !== null && $daysLeft <= 7 && $code->status() === 'active'])>
                                    {{ $code->expires_at?->setTimezone($tz)->format('d/m/Y') ?? 'Not expiring' }}
                                    @if ($daysLeft !== null && $code->status() === 'active')
                                        <span class="block text-[10px] font-normal text-muted">{{ $daysLeft <= 1 ? 'win today or tomorrow' : "{$daysLeft} days missing" }}</span>
                                    @endif
                                </td>
                                <td><x-badge :variant="$code->statusVariant()" soft>{{ $code->statusLabel() }}</x-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
            @if ($codes->hasPages())
                <x-slot:footer><x-pagination :paginator="$codes" label="codes" /></x-slot:footer>
            @endif
        </x-admin.card>

        <x-admin.card title="Create Codes" icon="plus" class="self-start">
            <form method="POST" action="{{ route('admin.codes.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <x-field name="vip_days" type="number" label="VIP Days" value="0" min="0" max="3650" />
                    <x-field name="coins" type="number" label="Coins" value="0" min="0" max="1000000" />
                </div>

                <div>
                    <x-form.label>Code format</x-form.label>
                    <div class="space-y-1.5">
                        <x-radio name="format" value="random" :checked="$format === 'random'" hint="Ex.: 7K2P-QW9M-HX4T">Random</x-radio>
                        <x-radio name="format" value="prefix" :checked="$format === 'prefix'" hint="E.g. NATAL-7K2P-QW9M. Good for event lots.">Random with prefix</x-radio>
                        <x-radio name="format" value="custom" :checked="$format === 'custom'" hint="Ex.: WELCOME2026. One code only, with various uses.">Personalizado</x-radio>
                    </div>
                    <x-form.error name="format" />
                </div>
                <div data-show-if="format=prefix">
                    <x-field name="prefix" label="Prefixo" maxlength="10" placeholder="NATAL" hint="2 to 10 letters or numbers." />
                </div>
                <div data-show-if="format=custom">
                    <x-field name="custom_code" label="Code" maxlength="32" placeholder="BEMVINDO2026" class="font-mono uppercase" hint="The player can type with or without hyphens, in uppercase or lowercase." />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <x-field name="count" type="number" label="How many codes" :value="old('count', 1)" min="1" max="100" mark="required" required />
                    <x-field name="max_uses" type="number" label="Uses by code" :value="old('max_uses', 1)" min="1" max="100000" mark="required" required hint="Different accounts." />
                </div>
                <x-field name="expires_at" type="date" label="Valid to" mark="optional" hint="Empty = does not expire." />
                <x-field name="note" label="Annotation" maxlength="255" mark="optional" hint="Only the staff sees it, e.g., Discord draw." />
                <x-button variant="success" icon="plus" block>Create</x-button>
            </form>
        </x-admin.card>
    </div>
@endsection
