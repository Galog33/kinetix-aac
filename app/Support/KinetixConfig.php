<?php

namespace App\Support;

/**
 * O que o jogador pode saber do config.toml de um mundo do Kinetix (`World::$kinetixConfig`): tipo de PvP e rates.
 *
 * O arquivo também guarda a senha do banco. Por isso só as seções [world] e [rates] são lidas, e delas só estes campos.
 * O que falta no arquivo tem o mesmo padrão do servidor (crates/kinetix-server/src/config.rs).
 */
class KinetixConfig
{
    /** Tipo de mundo no config.toml => nome em CanaryWorld. */
    private const PVP = [
        'open' => 'open-pvp',
        'optional' => 'optional-pvp',
        'hardcore' => 'hardcore-pvp',
        'retro-open' => 'retro-open-pvp',
        'retro-hardcore' => 'retro-hardcore-pvp',
    ];

    private const RATES = [
        'skill' => 'Skill',
        'magic' => 'Magic Level',
        'loot' => 'Loot',
        'bestiary' => 'Bestiário',
        'proficiency' => 'Proficiência de Arma',
    ];

    private const NUMBER = '([0-9][0-9_]*(?:\.[0-9_]+)?)';

    /** `worldType` do mundo, ou null se o arquivo não puder ser lido ou tiver um tipo desconhecido. */
    public static function worldType(World $world): ?string
    {
        $section = self::sections($world)['world'] ?? null;
        if ($section === null) {
            return null;
        }
        $type = preg_match('/^\h*pvp\h*=\h*["\']([^"\']*)["\']/m', $section, $m) ? $m[1] : 'open';

        return self::PVP[$type] ?? null;
    }

    /**
     * Rates do mundo, ou null se ele não for do Kinetix ou o arquivo não puder ser lido.
     *
     * @return ?array{stages: array<int, array{from: int, to: ?int, multiplier: float}>, others: array<string, float>, beginners: bool}
     */
    public static function rates(World $world): ?array
    {
        $sections = self::sections($world);
        if (! isset($sections['world'])) {
            return null;
        }
        $rates = $sections['rates'] ?? '';

        $others = [];
        foreach (self::RATES as $key => $label) {
            $others[$label] = self::number($rates, $key) ?? 1.0;
        }

        return [
            'stages' => self::stages($rates),
            'others' => $others,
            'beginners' => preg_match('/^\h*helps_beginners\h*=\h*false\b/m', $rates) !== 1,
        ];
    }

    /** @return array<int, array{from: int, to: ?int, multiplier: float}> */
    private static function stages(string $rates): array
    {
        // Antes do primeiro estágio, a rate é 1.
        $steps = [1 => 1.0];
        if (preg_match('/^\h*experience\h*=\h*\[(.*?)\]/ms', $rates, $list)) {
            preg_match_all('/\{([^{}]*)\}/', $list[1], $entries);
            foreach ($entries[1] as $entry) {
                [$level, $rate] = [self::number($entry, 'level', '\b'), self::number($entry, 'rate', '\b')];
                if ($level !== null && $rate !== null) {
                    $steps[max(1, (int) $level)] = $rate;
                }
            }
        }
        ksort($steps);

        $levels = array_keys($steps);

        return array_map(fn (int $i, int $from) => [
            'from' => $from,
            'to' => isset($levels[$i + 1]) ? $levels[$i + 1] - 1 : null,
            'multiplier' => $steps[$from],
        ], array_keys($levels), $levels);
    }

    private static function number(string $text, string $key, string $start = '^\h*'): ?float
    {
        return preg_match('/'.$start.$key.'\h*=\h*'.self::NUMBER.'/m', $text, $m) ? (float) str_replace('_', '', $m[1]) : null;
    }

    /** @return array<string, string> texto de [world] e [rates], sem comentários */
    private static function sections(World $world): array
    {
        $path = $world->kinetixConfig;
        if ($path === null || ! is_file($path) || ! is_readable($path)) {
            return [];
        }

        $found = [];
        $current = null;
        foreach (preg_split('/\R/', (string) file_get_contents($path)) as $line) {
            $line = preg_replace('/#.*$/', '', $line);
            if (preg_match('/^\h*\[+\h*([A-Za-z0-9_.-]+)\h*\]+\h*$/', $line, $m)) {
                $current = in_array($m[1], ['world', 'rates'], true) ? $m[1] : null;
                if ($current !== null) {
                    $found[$current] ??= '';
                }
            } elseif ($current !== null) {
                $found[$current] .= $line."\n";
            }
        }

        return $found;
    }
}
