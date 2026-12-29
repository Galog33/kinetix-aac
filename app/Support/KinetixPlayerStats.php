<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Refreshes the website's Canary-compatible statistics from the saved native
 * Kinetix characters. Account ownership and other website-owned fields stay
 * with the website. Characters that have never entered the game keep their
 * creation values.
 */
class KinetixPlayerStats
{
    private const SKILLS = [
        0 => ['maglevel', 'manaspent'],
        1 => ['skill_fist', 'skill_fist_tries'],
        2 => ['skill_club', 'skill_club_tries'],
        3 => ['skill_sword', 'skill_sword_tries'],
        4 => ['skill_axe', 'skill_axe_tries'],
        5 => ['skill_dist', 'skill_dist_tries'],
        6 => ['skill_shielding', 'skill_shielding_tries'],
        7 => ['skill_fishing', 'skill_fishing_tries'],
    ];

    public static function refresh(): void
    {
        // With OT_WORLD_DATABASE the site reads the game data live (GameWorld), so there is nothing to copy.
        $world = Worlds::default();
        if ($world->kinetixConfig === null || $world->database !== null) {
            return;
        }

        $settings = KinetixConfig::databaseNames($world);
        if ($settings === null) {
            return;
        }

        $db = DB::connection('canary');
        $schema = $settings['database'] ?? null;
        if (! is_string($schema) || ! preg_match('/^[a-zA-Z0-9_]+$/D', $schema)
            || ($db->getDriverName() !== 'sqlite' && ($settings['website'] ?? null) !== $db->getDatabaseName())) {
            throw new RuntimeException('Kinetix database configuration does not match the website database.');
        }

        Cache::lock('kinetix-player-stats', 30)->block(5, function () use ($db, $schema): void {
            $changed = false;
            $db->table('players')
                ->join($schema.'.characters as native', function ($join): void {
                    $join->on('native.id', '=', 'players.id')->on('native.account_id', '=', 'players.account_id');
                })
                ->where('players.deletion', 0)
                ->select('players.id', 'players.account_id', 'players.level', 'players.vocation', 'players.experience',
                    'native.experience as native_experience', 'native.vocation as native_vocation')
                ->addSelect(array_map(fn ($column) => 'players.'.$column, array_merge(...self::SKILLS)))
                ->chunkById(500, function ($rows) use ($db, $schema, &$changed): void {
                    $skills = $db->table($schema.'.character_skills')
                        ->whereIn('character_id', $rows->pluck('id'))->get()->groupBy('character_id');
                    foreach ($rows as $row) {
                        // The legacy website experience column is a signed BIGINT.
                        // Preserve the saved value for all representable experience.
                        $experience = (int) $row->native_experience;
                        $level = self::levelForExperience($experience);
                        $vocation = (int) $row->native_vocation;
                        $values = compact('experience', 'level', 'vocation');
                        foreach ($skills->get($row->id, []) as $skill) {
                            if (isset(self::SKILLS[$skill->skill])) {
                                [$skillLevel, $skillTries] = self::SKILLS[$skill->skill];
                                $values[$skillLevel] = (int) $skill->level;
                                $values[$skillTries] = (string) $skill->tries;
                            }
                        }
                        $values = array_filter($values, fn ($value, $column) => (string) $value !== (string) $row->$column, ARRAY_FILTER_USE_BOTH);
                        if ($values === []) {
                            continue;
                        }
                        $updated = $db->table('players')->where('id', $row->id)->where('account_id', $row->account_id)
                            ->where('deletion', 0)->update($values);
                        $changed = $changed || $updated > 0;
                    }
                }, 'players.id', 'id');

            if ($changed) {
                // Invalidate only the ranking cache, rather than other website state.
                Cache::forever('kinetix-highscores-revision', bin2hex(random_bytes(8)));
            }
        });
    }

    /** Mirrors kinetix-game/src/player.rs. Integer comparisons avoid rounding at level boundaries. */
    public static function levelForExperience(int $experience): int
    {
        $reached = 1;
        $beyond = 1_100_000;
        $units = intdiv(max(0, $experience), 50);
        while ($beyond - $reached > 1) {
            $level = $reached + intdiv($beyond - $reached, 2);
            $threshold = intdiv(($level - 1) * ($level * $level - 5 * $level + 12), 3);
            if ($threshold <= $units) {
                $reached = $level;
            } else {
                $beyond = $level;
            }
        }

        return $reached;
    }
}
