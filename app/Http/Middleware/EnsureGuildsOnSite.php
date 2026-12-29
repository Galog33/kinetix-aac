<?php

namespace App\Http\Middleware;

use App\Support\GuildTables;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Barra criar e mudar guildas pelo site num mundo do Kinetix, onde isso se faz dentro do jogo. */
class EnsureGuildsOnSite
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! GuildTables::isReadOnly()) {
            return $next($request);
        }
        $name = $request->route('name');
        $target = match (true) {
            $request->routeIs('admin.*') => redirect()->route('admin.guilds'),
            is_string($name) => redirect()->route('guilds.show', $name),
            default => redirect()->route('guilds'),
        };

        return $target->with('toast', ['message' => __('Neste mundo, guildas são criadas e cuidadas dentro do jogo. O site só mostra.'), 'type' => 'info']);
    }
}
