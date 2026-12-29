{{-- Barra superior (topbar.png): Discord, Instagram, Download, online e idiomas --}}
<div class="tb-topbar">
    <div class="tb-topbarContent">
        <a href="{{ config('ot.links.discord') }}" target="_blank" rel="noopener noreferrer" class="tb-topbarLink" aria-label="Discord">
            <x-icon name="discord" class="w-4 h-4" /><span class="tb-labelHideOnMobile">Discord</span>
        </a>
        <a href="{{ config('ot.links.instagram') }}" target="_blank" rel="noopener noreferrer" class="tb-topbarLink" aria-label="Instagram">
            <x-icon name="instagram" class="w-4 h-4" /><span class="tb-labelHideOnMobile">Instagram</span>
        </a>
        <a href="{{ config('ot.links.download') }}" class="tb-topbarLink tb-hideOnMobile">
            <x-icon name="download" class="w-4 h-4" /><span>Download</span>
        </a>
        <div class="tb-separator tb-hideOnMobile"></div>
        <a href="{{ route('worlds') }}" class="tb-onlineCount">
            <x-icon name="users" class="w-4 h-4 text-online" />
            <span class="tb-onlineNumber">{{ ($server['online'] ?? null) !== null ? $server['online'] : '—' }}</span>
            <span class="tb-onlineLabel tb-labelHideOnMobile">Online</span>
        </a>
        <div class="tb-separator tb-hideOnMobile"></div>
        <form method="POST" action="{{ route('language.update') }}" class="flex items-center gap-0.5" aria-label="{{ __('Idioma') }}">
            @csrf
            @foreach (['en' => ['en', 'English'], 'pt_BR' => ['pt', 'Português']] as $locale => [$flag, $label])
                <button type="submit" name="locale" value="{{ $locale }}" aria-label="{{ $label }}" data-tooltip="{{ $label }}" aria-pressed="{{ app()->getLocale() === $locale ? 'true' : 'false' }}"
                    @class(['px-1 py-0.5 rounded transition-colors', 'bg-accent ring-1 ring-white/30' => app()->getLocale() === $locale, 'opacity-60 hover:opacity-100' => app()->getLocale() !== $locale])>
                    <x-flag :code="$flag" />
                </button>
            @endforeach
        </form>
    </div>
</div>
