<?php

namespace App\Support;

/** Valores públicos simples do config.toml do Kinetix. */
class KinetixConfig
{
    /** Lê somente as seções e os campos de configuração exibidos ao jogador. */
    public static function read(?World $world = null): ?array
    {
        $path = ($world ?? Worlds::default())->kinetixConfig;
        if (! $path) {
            return null;
        }
        if (! is_file($path)) {
            $path = base_path($path);
        }
        if (! is_readable($path) || ! is_file($path)) {
            return null;
        }
        $contents = file_get_contents($path);
        if ($contents === false) {
            return null;
        }
        $contents = str_replace("\r\n", "\n", $contents);
        $sections = [];
        $parts = preg_split('/^\h*\[([a-z][a-z0-9_.-]*)\]\h*(?:#[^\r\n]*)?$/m', $contents, -1, PREG_SPLIT_DELIM_CAPTURE);
        for ($i = 1; $i + 1 < count($parts); $i += 2) {
            if (in_array($parts[$i], ['world', 'rates'], true)) {
                $sections[$parts[$i]] = preg_replace('/#[^\r\n]*/', '', $parts[$i + 1]);
            }
        }
        if (! isset($sections['world'])) {
            return null;
        }

        $pvp = preg_match('/^\h*pvp\h*=\h*["\']([a-z-]+)["\']\h*$/m', $sections['world'], $match) ? $match[1] : 'open';
        $rates = $sections['rates'] ?? '';
        $number = static function (string $key) use ($rates): float {
            if (! preg_match('/^\h*'.preg_quote($key, '/').'\h*=\h*([0-9_]+(?:\.[0-9_]+)?(?:[eE][+-]?[0-9_]+)?)\h*$/m', $rates, $match)) {
                return 1.0;
            }

            return (float) str_replace('_', '', $match[1]);
        };
        $experience = [1 => 1.0];
        if (preg_match('/^\h*experience\h*=\h*\[([^\]]*)\]/ms', $rates, $array)) {
            preg_match_all('/\{([^{}]+)\}/', $array[1], $entries);
            foreach ($entries[1] as $entry) {
                if (preg_match('/\blevel\s*=\s*([0-9_]+)/', $entry, $level)
                    && preg_match('/\brate\s*=\s*([0-9_]+(?:\.[0-9_]+)?(?:[eE][+-]?[0-9_]+)?)/', $entry, $rate)) {
                    $experience[max(1, (int) str_replace('_', '', $level[1]))] = (float) str_replace('_', '', $rate[1]);
                }
            }
        }
        ksort($experience);
        $stages = [];
        $levels = array_keys($experience);
        foreach ($levels as $index => $level) {
            $stages[] = ['from' => $level, 'to' => isset($levels[$index + 1]) ? $levels[$index + 1] - 1 : null, 'multiplier' => $experience[$level]];
        }

        return [
            'pvp' => ['open' => 'open-pvp', 'optional' => 'optional-pvp', 'hardcore' => 'hardcore-pvp',
                'retro-open' => 'retro-open-pvp', 'retro-hardcore' => 'retro-hardcore-pvp'][$pvp] ?? 'open-pvp',
            'stages' => ['experience' => $stages],
            'rates' => ['Skill' => $number('skill'), 'Magic Level' => $number('magic'), 'Loot' => $number('loot'),
                'Bestiary' => $number('bestiary'), 'Proficiência de Arma' => $number('proficiency')],
        ];
    }
}
