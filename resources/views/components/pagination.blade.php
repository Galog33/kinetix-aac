@props(['paginator', 'label' => __('registros')])
{{-- Paginação numerada (Rankings, Bazar, Guildas...). Ex.: <x-pagination :paginator="$guilds" :label="__('guildas')" /> --}}
@if ($paginator->total() > 0)
    @php
        $cur = $paginator->currentPage(); $last = $paginator->lastPage();
        $from = max(1, min($cur - 2, $last - 4)); $to = min($last, $from + 4);
        $links = [['chevrons-left', $cur > 1 ? 1 : null, __('Primeira Página')], ['chevron-left', $cur > 1 ? $cur - 1 : null, __('Página Anterior')]];
        foreach (range($from, $to) as $n) { $links[] = [null, $n === $cur ? null : $n, (string) $n, $n === $cur]; }
        $links[] = ['chevron-right', $cur < $last ? $cur + 1 : null, __('Próxima Página')];
        $links[] = ['chevrons-right', $cur < $last ? $last : null, __('Última Página')];
    @endphp
    <div class="py-3 flex flex-col items-center gap-2">
        <div class="text-[10px] text-muted">{{ __('Mostrando') }} <x-number :value="$paginator->firstItem()" />-<x-number :value="$paginator->lastItem()" /> {{ __('de') }} <x-number :value="$paginator->total()" /> {{ $label }}</div>
        @if ($paginator->hasPages())
            <nav class="flex flex-wrap items-center justify-center gap-1" aria-label="{{ __('Páginas') }}">
                @foreach ($links as $link)
                    @php
                        [$ico, $target, $text] = $link;
                        $active = $link[3] ?? false;
                    @endphp
                    <{{ $target ? 'a' : 'span' }} @if ($target) href="{{ $paginator->url($target) }}" @endif
                        @class(['hs-page', 'is-active' => $active, 'is-disabled' => ! $target && ! $active])
                        @if ($ico) title="{{ $text }}" @endif @if ($active) aria-current="page" @endif>
                        @if ($ico)
                            <x-icon :name="$ico" class="w-3 h-3" />
                        @else
                            {{ $text }}
                        @endif
                    </{{ $target ? 'a' : 'span' }}>
                @endforeach
            </nav>
        @endif
    </div>
@endif
