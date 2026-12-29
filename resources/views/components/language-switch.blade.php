@props([])
{{-- Seletor de idioma da interface, sem alterar a conta do jogador. <x-language-switch /> --}}
<form method="POST" action="{{ route('language.update') }}" class="flex items-center gap-1" aria-label="{{ __('Idioma') }}">
    @csrf
    <x-button type="submit" size="sm" :variant="app()->getLocale() === 'pt_BR' ? 'primary' : 'secondary'" name="locale" value="pt_BR" :aria-pressed="app()->getLocale() === 'pt_BR' ? 'true' : 'false'">Português</x-button>
    <x-button type="submit" size="sm" :variant="app()->getLocale() === 'en' ? 'primary' : 'secondary'" name="locale" value="en" :aria-pressed="app()->getLocale() === 'en' ? 'true' : 'false'">English</x-button>
</form>
