<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const LOCALES = ['pt_BR', 'en'];

    /** Guarda a escolha quando a sessão acaba (sair da conta ou expirar). */
    public const COOKIE = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale') ?? $request->cookie(self::COOKIE) ?? config('app.locale');
        App::setLocale(in_array($locale, self::LOCALES, true) ? $locale : 'pt_BR');

        return $next($request);
    }
}
