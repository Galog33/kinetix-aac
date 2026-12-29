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
        <span class="flex items-center gap-1 px-1 py-0.5 rounded bg-accent ring-1 ring-white/30" title="English" aria-label="Website language: English">
            <x-flag code="en" />
            <span class="hidden sm:inline">EN</span>
        </span>
    </div>
</div>
