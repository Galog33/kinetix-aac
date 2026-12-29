<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Estatísticas salvas no mundo do Kinetix, sobrepostas apenas aos dados exibidos pelo site. */
class KinetixPlayerStats
{
    /** Número do skill no Kinetix => coluna de players. */
    public const COLUMNS = ['maglevel', 'skill_fist', 'skill_club', 'skill_sword', 'skill_axe', 'skill_dist', 'skill_shielding', 'skill_fishing'];

    public static function database(?World $world = null): ?string
    {
        $database = ($world ?? Worlds::default())->database;
        if ($database !== null && ! preg_match('/^[a-zA-Z0-9_]+$/D', $database)) {
            throw new InvalidArgumentException('Nome inválido do banco do Kinetix.');
        }

        return $database;
    }

    /** Nível pela experiência, com aritmética inteira mesmo para BIGINT UNSIGNED. */
    public static function levelFor(int|string $experience): int
    {
        $digits = (string) $experience;
        $units = intdiv((int) substr($digits, 0, -1), 5); // floor(experience / 50) without overflowing PHP_INT_MAX
        [$reached, $beyond] = [1, 1_100_000];
        while ($beyond - $reached > 1) {
            $middle = intdiv($reached + $beyond, 2);
            $needed = intdiv(($middle - 1) * ($middle * $middle - 5 * $middle + 12), 3);
            if ($needed <= $units) {
                $reached = $middle;
            } else {
                $beyond = $middle;
            }
        }

        return $reached;
    }

    /** Lê a lista em duas consultas, preservando a identidade e os campos de propriedade do site. */
    public static function overlay(Collection $players, ?World $world = null): Collection
    {
        $database = self::database($world);
        if ($database === null || $players->isEmpty()) {
            return $players;
        }

        $db = DB::connection('canary');
        $native = $db->table("{$database}.characters")
            ->whereIn('id', $players->pluck('id'))->get(['id', 'account_id', 'experience', 'vocation'])->keyBy('id');
        $skills = $db->table("{$database}.character_skills")
            ->whereIn('character_id', $native->keys())->get()->groupBy('character_id');

        return $players->map(function (object $player) use ($native, $skills): object {
            $character = $native->get($player->id);
            if ($character === null || (string) $character->account_id !== (string) $player->account_id) {
                return $player;
            }
            $values = [
                'experience' => $character->experience,
                'level' => self::levelFor($character->experience),
                'vocation' => (int) $character->vocation,
            ];
            $known = collect($skills->get($player->id, []))->keyBy('skill');
            foreach (self::COLUMNS as $skill => $column) {
                $values[$column] = (int) ($known->get($skill)->level ?? ($skill === 0 ? 0 : 10));
                $triesColumn = $skill === 0 ? 'manaspent' : $column.'_tries';
                $values[$triesColumn] = $known->get($skill)->tries ?? 0;
            }

            return $player instanceof Model ? (clone $player)->forceFill($values) : (object) array_merge((array) $player, $values);
        });
    }
}
