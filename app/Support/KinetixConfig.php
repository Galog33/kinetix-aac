<?php

namespace App\Support;

/** Reads the public settings and database names used by Kinetix from its TOML configuration. */
class KinetixConfig
{
    /** @return array<string, mixed>|null */
    public static function read(): ?array
    {
        $path = config('ot.kinetix_config');
        if (! $path) {
            return null;
        }
        if (! is_file($path)) {
            $path = base_path($path);
        }
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $source = file_get_contents($path);
        if ($source === false) {
            return null;
        }

        // Kinetix uses simple sections and an inline (possibly multiline) array
        // of experience stages. Only consume known settings, never credentials.
        $sections = [];
        // Array values also contain brackets; split on actual section headers.
        $parts = preg_split('/^\s*\[([a-z][a-z0-9_.-]*)\]\s*(?:#[^\r\n]*)?$/m', $source, -1, PREG_SPLIT_DELIM_CAPTURE);
        for ($i = 1; $i + 1 < count($parts); $i += 2) {
            if (in_array($parts[$i], ['world', 'rates', 'database'], true)) {
                $sections[$parts[$i]] = preg_replace('/#[^\r\n]*/', '', $parts[$i + 1]);
            }
        }
        if (! isset($sections['world'], $sections['database'])) {
            return null;
        }

        $string = static function (string $section, string $key) use ($sections): ?string {
            return preg_match('/^\s*'.preg_quote($key, '/').'\s*=\s*["\']([^"\'\r\n]+)["\']\s*$/m', $sections[$section] ?? '', $m) ? $m[1] : null;
        };
        $rates = $sections['rates'] ?? '';
        $number = static function (string $key, float $default) use ($rates): float {
            if (! preg_match('/^\s*'.preg_quote($key, '/').'\s*=\s*([0-9_]+(?:\.[0-9_]+)?(?:[eE][+-]?[0-9_]+)?)\s*$/m', $rates, $m)) {
                return $default;
            }

            return (float) str_replace('_', '', $m[1]);
        };
        $stages = [1 => 1.0];
        if (preg_match('/^\s*experience\s*=\s*\[([^\]]*)\]/ms', $rates, $array)) {
            preg_match_all('/\{([^{}]+)\}/', $array[1], $entries);
            foreach ($entries[1] as $entry) {
                if (preg_match('/\blevel\s*=\s*([0-9_]+)/', $entry, $level)
                    && preg_match('/\brate\s*=\s*([0-9_]+(?:\.[0-9_]+)?(?:[eE][+-]?[0-9_]+)?)/', $entry, $rate)) {
                    $stages[max(1, (int) str_replace('_', '', $level[1]))] = (float) str_replace('_', '', $rate[1]);
                }
            }
        }
        ksort($stages);
        $pvp = ['open' => 'Open PvP', 'optional' => 'Optional PvP', 'hardcore' => 'Hardcore PvP',
            'retro-open' => 'Retro Open PvP', 'retro-hardcore' => 'Retro Hardcore PvP'];

        return [
            'database' => $string('database', 'name'),
            'website' => $string('database', 'website'),
            'pvp' => $pvp[$string('world', 'pvp') ?? 'open'] ?? 'Open PvP',
            'helps_beginners' => ! preg_match('/^\s*helps_beginners\s*=\s*false\s*$/m', $rates),
            'experience' => $stages,
            'rates' => [
                'Skill' => $number('skill', 1),
                'Magic Level' => $number('magic', 1),
                'Loot' => $number('loot', 1),
                'Bestiary' => $number('bestiary', 1),
                'Weapon Proficiency' => $number('proficiency', 1),
            ],
        ];
    }
}
