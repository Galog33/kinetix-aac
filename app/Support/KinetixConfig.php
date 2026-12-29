<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * O que o jogador pode saber do config.toml de um mundo do Kinetix (`World::$kinetixConfig`): tipo de PvP e rates.
 *
 * O arquivo também guarda a senha do banco. Por isso só as seções [world], [rates] e [data] são lidas, e delas só estes campos.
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

    /**
     * [database] name and website of the default world, used only by KinetixPlayerStats. Never credentials.
     *
     * @return ?array{database: ?string, website: ?string}
     */
    public static function databaseNames(World $world): ?array
    {
        $path = self::path($world);
        if ($path === null || ! isset(self::sections($world)['world'])) {
            return null;
        }
        if (! preg_match('/^\h*\[database\]\h*(?:#.*)?$(.*?)(?=^\h*\[|\z)/ms', (string) file_get_contents($path), $section)) {
            return null;
        }
        $string = fn (string $key) => preg_match('/^\h*'.$key.'\h*=\h*["\']([^"\'\r\n]+)["\']/m', $section[1], $m) ? $m[1] : null;

        return ['database' => $string('name'), 'website' => $string('website')];
    }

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

    /** Hora do server save (HH:MM), ou null se o mundo não for do Kinetix ou o arquivo não puder ser lido. */
    public static function saveTime(World $world): ?string
    {
        return preg_match('/^\h*globalServerSaveTime\h*=\h*["\'](\d{1,2}:\d{2})/m', self::dataFile($world, 'settings.toml'), $m) ? $m[1] : null;
    }

    /**
     * O que o dono do servidor pede de quem tem casa: level para conseguir uma e dias sem entrar até perdê-la. 0 = não pede.
     *
     * @return array{level: int, daysAway: int}
     */
    public static function houseRules(World $world): array
    {
        $file = self::dataFile($world, 'settings.toml');

        return [
            'level' => (int) self::number($file, 'houseBuyLevel'),
            'daysAway' => (int) self::number($file, 'houseLoseAfterInactivity'),
        ];
    }

    /**
     * Minutos de descanso que devolvem um de stamina: até 39 horas e acima disso. Null se não devolver ou não for conhecido.
     *
     * @return ?array{common: int, bonus: int}
     */
    public static function restingStamina(World $world): ?array
    {
        $file = self::dataFile($world, 'systems/daily-reward/daily-reward.toml');
        $common = (int) self::number($file, 'stamina_minutes');
        $bonus = (int) self::number($file, 'bonus_stamina_minutes');

        return $common > 0 && $bonus > 0 ? ['common' => $common, 'bonus' => $bonus] : null;
    }

    /**
     * Casas do mapa: número => o que não muda de cada uma. Vêm dos arquivos que os editores gravam ao lado do mapa
     * (para world.otbm, world-house.xml). Vazio se o mundo não for do Kinetix ou o arquivo não puder ser lido.
     *
     * @return array<int, array{name: string, town_id: int, size: int, beds: int, rent: int, guildhall: bool}>
     */
    public static function houses(World $world): array
    {
        $maps = preg_match('/^\h*map\h*=\h*(\[.*?\]|["\'][^"\']*["\'])/ms', self::sections($world)['data'] ?? '', $m)
            && preg_match_all('/["\']([^"\']+)["\']/', $m[1], $names) ? $names[1] : [];

        $houses = [];
        foreach ($maps as $map) {
            $path = self::dataPath($world, 'world/'.preg_replace('/\.[^.\/\\\\]*$/', '', $map).'-house.xml');
            $houses += $path === null ? [] : Cache::rememberForever('kinetix-houses.'.md5($path).'.'.filemtime($path), fn () => self::readHouses($path));
        }

        return $houses;
    }

    /** @return array<int, array{name: string, town_id: int, size: int, beds: int, rent: int, guildhall: bool}> */
    private static function readHouses(string $path): array
    {
        $xml = @simplexml_load_string((string) file_get_contents($path));
        $houses = [];
        foreach ($xml === false ? [] : $xml->house as $house) {
            $houses[(int) $house['houseid']] = [
                'name' => (string) $house['name'], 'town_id' => (int) $house['townid'], 'size' => (int) $house['size'],
                'beds' => (int) $house['beds'], 'rent' => (int) $house['rent'], 'guildhall' => in_array((string) $house['guildhall'], ['true', '1'], true),
            ];
        }

        return $houses;
    }

    /** Texto de um arquivo da pasta de dados do mundo, ou vazio. */
    private static function dataFile(World $world, string $name): string
    {
        $path = self::dataPath($world, $name);

        return $path === null ? '' : (string) file_get_contents($path);
    }

    /** Caminho de um arquivo da pasta de dados do mundo ([data] folder, relativa ao config.toml), ou null se não der para ler. */
    public static function dataPath(World $world, string $name): ?string
    {
        $sections = self::sections($world);
        if (! isset($sections['world'])) {
            return null;
        }
        $folder = preg_match('/^\h*folder\h*=\h*["\']([^"\']+)["\']/m', $sections['data'] ?? '', $m) ? $m[1] : 'data';
        if (! preg_match('#^([A-Za-z]:)?[/\\\\]#', $folder)) {
            $folder = dirname((string) self::path($world)).'/'.$folder;
        }
        $path = $folder.'/'.$name;

        return is_file($path) && is_readable($path) ? $path : null;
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

    /** The config.toml of the world: absolute, or relative to the website. */
    private static function path(World $world): ?string
    {
        $path = $world->kinetixConfig;
        if ($path === null) {
            return null;
        }

        return is_file($path) ? $path : (is_file(base_path($path)) ? base_path($path) : null);
    }

    /** @return array<string, string> texto de [world], [rates] e [data], sem comentários */
    private static function sections(World $world): array
    {
        $path = self::path($world);
        if ($path === null || ! is_readable($path)) {
            return [];
        }

        $found = [];
        $current = null;
        foreach (preg_split('/\R/', (string) file_get_contents($path)) as $line) {
            $line = preg_replace('/#.*$/', '', $line);
            if (preg_match('/^\h*\[+\h*([A-Za-z0-9_.-]+)\h*\]+\h*$/', $line, $m)) {
                $current = in_array($m[1], ['world', 'rates', 'data'], true) ? $m[1] : null;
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
