<?php

namespace App\Support;

use App\Models\Canary\Account;
use Illuminate\Support\Facades\DB;

/**
 * Badges da conta, com as mesmas regras do Canary (src/game/game.cpp e player_badge.cpp).
 * Torneios não existem no servidor, então essas badges nunca são desbloqueadas.
 */
class AccountBadges
{
    /** id => [nome, tipo, valor, descrição] */
    public const BADGES = [
        1 => ['Fledegeling Hero', 'age', 1, 'He\'s at least a year old.'],
        2 => ['Veteran Hero', 'age', 5, 'He\'s at least five years old.'],
        3 => ['Senior Hero', 'age', 10, 'She\'s at least 10 years old.'],
        4 => ['Ancient Hero', 'age', 15, 'She\'s at least 15.'],
        5 => ['Exalted Hero', 'age', 20, 'He\'s at least 20 years old.'],
        6 => ['Tibia Loyalist (Grade 1)', 'loyalty', 100, '100 points of loyalty.'],
        7 => ['Tibia Loyalist (Grade 2)', 'loyalty', 1000, '1,000 points of loyalty.'],
        8 => ['Tibia Loyalist (Grade 3)', 'loyalty', 5000, '5,000 loyalty points.'],
        9 => ['Global Player (Grade 1)', 'levels', 500, 'Sum of the levels of the account characters reaches 500.'],
        10 => ['Global Player (Grade 2)', 'levels', 1000, 'Sum of the levels of the account characters reaches 1,000.'],
        11 => ['Global Player (Grade 3)', 'levels', 2000, 'Sum of the levels of the account characters reaches 2,000.'],
        12 => ['Master Class (Grade 1)', 'vocations', 100, 'A Knight, a Paladin, a Sorcerer and a Druid of level 100 or more.'],
        13 => ['Master Class (Grade 2)', 'vocations', 250, 'A Knight, a Paladin, a Sorcerer and a Level 250 Druid or more.'],
        14 => ['Master Class (Grade 3)', 'vocations', 500, 'A Knight, a Paladin, a Sorcerer and a Level 500 Druid or more.'],
        15 => ['Freshman of the Tournament', 'tournament', 1, 'Participar de 1 torneio.'],
        16 => ['Regular of the Tournament', 'tournament', 5, 'Participar de 5 torneios.'],
        17 => ['Hero of the Tournament', 'tournament', 10, 'Participar de 10 torneios.'],
        18 => ['Tournament Competitor', 'tournament', 1000, '1,000 points in tournaments.'],
        19 => ['Tournament Challenger', 'tournament', 2500, '2,500 points in tournaments.'],
        20 => ['Tournament Master', 'tournament', 5000, '5,000 points in tournaments.'],
        21 => ['Tournament Champion', 'tournament', 10000, '10,000 points in tournaments.'],
    ];

    /** Vocação base (como o Canary conta): 1 Sorcerer, 2 Druid, 3 Paladin, 4 Knight. Monks não contam. */
    private const BASE_VOCATION = [1 => 1, 5 => 1, 2 => 2, 6 => 2, 3 => 3, 7 => 3, 4 => 4, 8 => 4];

    /** Ids das badges desbloqueadas pela conta. */
    public static function unlocked(Account $account): array
    {
        $loyalty = Loyalty::points($account);
        $players = DB::connection('canary')->table('players')
            ->where('account_id', $account->id)->where('deletion', 0)->get(['level', 'vocation']);
        $levels = (int) $players->sum('level');

        $ids = [];
        foreach (self::BADGES as $id => [, $type, $amount]) {
            $ok = match ($type) {
                // O Canary calcula a idade a partir dos pontos de loyalty (pontos / 365).
                'age' => intdiv($loyalty, 365) >= $amount,
                'loyalty' => $loyalty >= $amount,
                'levels' => $levels >= $amount,
                'vocations' => count(array_unique($players->where('level', '>=', $amount)
                    ->map(fn ($p) => self::BASE_VOCATION[$p->vocation] ?? null)->filter()->all())) === 4,
                default => false,
            };
            if ($ok) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /** Badges desbloqueadas que o dono deixou visíveis. */
    public static function visible(Account $account): array
    {
        $hidden = DB::table('account_badge_hidden')->where('account_id', $account->id)->pluck('badge_id')->map(fn ($v) => (int) $v)->all();

        return array_values(array_diff(self::unlocked($account), $hidden));
    }
}
