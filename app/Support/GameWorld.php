<?php

namespace App\Support;

use App\Models\Canary\BoostedBoss;
use App\Models\Canary\BoostedCreature;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * O que acontece dentro do jogo: níveis, quem está online, mortes, recorde. É o único lugar que sabe em que banco
 * isso fica: no do mundo, se ele for do Kinetix (`World::$database`), ou nas tabelas do Canary.
 *
 * O site só lê o banco do mundo; quem grava lá é o servidor do jogo. As consultas daqui saem com os nomes de
 * tabela e coluna do Canary, então servem no lugar de `players`, `players_online` e `player_deaths`.
 */
class GameWorld
{
    /** Ranking de Boss Points em character_scores do Kinetix. */
    public const BOSS_POINTS_RANKING = 14;

    /**
     * O Kinetix guarda só a experiência. Com x = nível - 2, a do nível é 50/3 × (x³ + 5x + 6): esta é a raiz
     * dessa conta. A folga do fim cobre o arredondamento (certo até o nível 10.000, conferido no MySQL).
     */
    private const LEVEL = 'FLOOR('.self::CUBE_ROOT.' - 5 / (3 * '.self::CUBE_ROOT.') + 2 + 1E-10)';

    private const CUBE_ROOT = 'POW(0.03E0 * own.experience - 3 + SQRT(POW(0.03E0 * own.experience - 3, 2) + 125E0 / 27), 1E0 / 3)';

    /** O que só o site sabe do personagem: o Kinetix não mexe nestas colunas ou avisa o site quando mudam. */
    private const KNOWN = ['id', 'name', 'account_id', 'group_id', 'deletion', 'comment', 'lastlogin', 'lastlogout', 'lastip', 'istutorial'];

    /** Coluna de players => a de characters no Kinetix. */
    private const OWN = [
        'vocation' => 'vocation', 'sex' => 'sex', 'experience' => 'experience', 'town_id' => 'town_id', 'looktype' => 'look',
        'lookhead' => 'look_head', 'lookbody' => 'look_body', 'looklegs' => 'look_legs', 'lookfeet' => 'look_feet', 'lookaddons' => 'look_addons',
    ];

    /** Skill em character_skills => coluna de players. */
    private const SKILLS = ['maglevel', 'skill_fist', 'skill_club', 'skill_sword', 'skill_axe', 'skill_dist', 'skill_shielding', 'skill_fishing'];

    /** Banco do mundo no Kinetix, ou null se o mundo é do Canary. */
    public static function database(): ?string
    {
        return Worlds::default()->database;
    }

    /** Personagens, com o nome `players`. `$skills` traz também skills, Boss Points e, no Kinetix, `charm_points`. */
    public static function characters(bool $skills = false): Builder
    {
        $world = self::database();

        return $world === null
            ? DB::connection('canary')->table('players')
            : DB::connection('canary')->query()->fromSub(self::worldCharacters($world, $skills), 'players');
    }

    /** Liga uma consulta aos personagens, com o nome `players`; `$id` é a coluna com o número do personagem. */
    public static function joinCharacters(Builder $query, string $id, bool $skills = false): void
    {
        $world = self::database();
        $world === null
            ? $query->join('players', 'players.id', '=', $id)
            : $query->joinSub(self::worldCharacters($world, $skills), 'players', 'players.id', '=', $id);
    }

    /**
     * Quem está no jogo agora: só a coluna `player_id`. O Kinetix anota a entrada e a saída de cada personagem; uma
     * entrada de antes da última abertura do servidor é de alguém que uma queda tirou do jogo.
     */
    public static function online(): Builder
    {
        $world = self::database();
        $db = DB::connection('canary');

        return $world === null
            ? $db->table('players_online')->select('player_id')
            : $db->table("{$world}.characters")->select('id as player_id')
                ->where('last_login_at', '>=', fn ($q) => $q->from("{$world}.server_runs")->selectRaw('MAX(started_at)'))
                ->where(fn ($q) => $q->whereNull('last_logout_at')->orWhereColumn('last_logout_at', '<', 'last_login_at'));
    }

    /**
     * Mortes, com o nome `player_deaths`: player_id, time, level, killed_by, is_player, mostdamage_by e
     * mostdamage_is_player. O Kinetix guarda as dos últimos 30 dias, com os culpados num texto só, como
     * "a rat and by Ana": é jogador quem tem o nome de um personagem do mundo. Sem culpado, o texto é vazio.
     */
    public static function deaths(): Builder
    {
        $world = self::database();
        $db = DB::connection('canary');
        if ($world === null) {
            return $db->table('player_deaths');
        }

        [$killer, $worst] = ["SUBSTRING_INDEX(falls.fell_by, ' and by ', 1)", "SUBSTRING_INDEX(falls.fell_by, ' and by ', -1)"];
        // `characters` compara textos pela regra do utf8mb4; `character_falls`, pela do banco, que pode ser outra.
        // Sem dizer qual vale, o MySQL recusa a consulta.
        $sameRules = ' COLLATE utf8mb4_0900_ai_ci';

        return $db->query()->fromSub(
            $db->table("{$world}.character_falls as falls")
                ->leftJoin("{$world}.characters as killers", 'killers.name', '=', DB::raw($killer.$sameRules))
                ->leftJoin("{$world}.characters as worst", 'worst.name', '=', DB::raw($worst.$sameRules))
                ->select('falls.character_id as player_id', 'falls.fell_at as time', 'falls.level')
                ->selectRaw("{$killer} as killed_by, CASE WHEN killers.id IS NULL THEN 0 ELSE 1 END as is_player")
                ->selectRaw("{$worst} as mostdamage_by, CASE WHEN worst.id IS NULL THEN 0 ELSE 1 END as mostdamage_is_player"),
            'player_deaths',
        );
    }

    /** Nome da casa do personagem, ou null. */
    public static function houseOf(int $player): ?string
    {
        $world = self::database();
        $db = DB::connection('canary');
        if ($world === null) {
            return $db->table('houses')->where('owner', $player)->value('name');
        }
        $house = $db->table("{$world}.houses")->where('owner_id', $player)->orderBy('id')->value('id');

        return $house === null ? null : (KinetixHouses::plans()[(int) $house]['name'] ?? null);
    }

    /**
     * Cidades do mapa. O servidor do Kinetix as anota ao abrir; as do Canary estão numa tabela.
     *
     * @return array<int, string> número => nome
     */
    public static function towns(): array
    {
        $own = self::database() === null ? null : self::worldData('map.towns');

        return is_array($own) && $own ? $own : DB::connection('canary')->table('towns')->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Maior número de jogadores online ao mesmo tempo. */
    public static function onlineRecord(): int
    {
        return self::database() === null
            ? (int) DB::connection('canary')->table('server_config')->where('config', 'players_record')->value('value')
            : (int) self::worldData('online-record');
    }

    /**
     * Criatura e chefe do dia.
     *
     * @return array{creature: ?array{name: string, race: int}, boss: ?array{name: string, race: int}}
     */
    public static function boosted(): array
    {
        if (self::database() === null) {
            $of = fn (?object $row) => $row ? ['name' => (string) $row->boostname, 'race' => (int) $row->raceid] : null;

            return ['creature' => $of(BoostedCreature::orderByDesc('date')->first()), 'boss' => $of(BoostedBoss::orderByDesc('date')->first())];
        }

        $of = fn (mixed $value) => is_array($value) && isset($value['name'], $value['race']) ? ['name' => (string) $value['name'], 'race' => (int) $value['race']] : null;

        return ['creature' => $of(self::worldData('boosted.creature')), 'boss' => $of(self::worldData('boosted.boss'))];
    }

    /** Um dado que os scripts do jogo guardam do personagem (ex.: "achievements.points"). */
    public static function data(int $player, string $name): mixed
    {
        $world = self::database();

        return $world === null
            ? CanaryKv::get("player.{$player}.{$name}")
            : self::json(DB::connection('canary')->table("{$world}.character_data")->where('character_id', $player)->where('name', $name)->value('value'));
    }

    /**
     * Todos os dados do personagem que começam com `$prefix`, sem o prefixo.
     *
     * @return array<string, mixed>
     */
    public static function dataScope(int $player, string $prefix): array
    {
        $world = self::database();
        if ($world === null) {
            return CanaryKv::scope("player.{$player}.{$prefix}");
        }

        $prefix = rtrim($prefix, '.').'.';
        $found = [];
        $rows = DB::connection('canary')->table("{$world}.character_data")->where('character_id', $player)
            ->where('name', 'like', addcslashes($prefix, '%_\\').'%')->pluck('value', 'name');
        foreach ($rows as $name => $value) {
            $found[substr((string) $name, strlen($prefix))] = self::json($value);
        }

        return $found;
    }

    /**
     * Quais destes personagens já pegaram o prêmio diário de hoje num mundo do Kinetix, que numera os dias de prêmio.
     *
     * @param  int[]  $players
     * @return int[]
     */
    public static function dailyRewardTaken(array $players): array
    {
        $today = (int) self::worldData('daily-reward.saves');
        $claimed = DB::connection('canary')->table(self::database().'.character_data')->whereIn('character_id', $players)
            ->where('name', 'daily-reward.claimed-server-save')->pluck('value', 'character_id');

        return $claimed->filter(fn (string $day) => (int) self::json($day) >= $today)->keys()->map(fn ($id) => (int) $id)->all();
    }

    /** Um dado que os scripts ou o servidor guardam do mundo do Kinetix. */
    public static function worldData(string $name): mixed
    {
        return self::json(DB::connection('canary')->table(self::database().'.world_data')->where('name', $name)->value('value'));
    }

    private static function json(?string $value): mixed
    {
        return $value === null ? null : json_decode($value, true);
    }

    /** Personagens de um mundo do Kinetix com as colunas de `players`. O que ainda não entrou no mundo fica como o site o criou. */
    private static function worldCharacters(string $database, bool $skills): Builder
    {
        $q = DB::connection('canary')->table('players as known')
            ->leftJoin("{$database}.characters as own", 'own.id', '=', 'known.id')
            ->leftJoin("{$database}.character_banks as bank", 'bank.character_id', '=', 'own.id')
            ->select(array_map(fn (string $column) => "known.{$column}", self::KNOWN))
            ->selectRaw('CASE WHEN own.id IS NULL THEN known.level ELSE '.self::LEVEL.' END as level')
            ->selectRaw('CASE WHEN own.id IS NULL THEN known.balance ELSE COALESCE(bank.balance, 0) END as balance');
        foreach (self::OWN as $column => $own) {
            $q->selectRaw("COALESCE(own.{$own}, known.{$column}) as {$column}");
        }
        if (! $skills) {
            return $q;
        }

        $q->leftJoin("{$database}.character_scores as bosses", fn ($join) => $join->on('bosses.character_id', '=', 'own.id')->where('bosses.ranking', self::BOSS_POINTS_RANKING))
            ->addSelect('own.charm_points')->selectRaw('COALESCE(bosses.points, 0) as boss_points');
        foreach (self::SKILLS as $skill => $column) {
            $q->leftJoin("{$database}.character_skills as s{$skill}", fn ($join) => $join->on("s{$skill}.character_id", '=', 'own.id')->where("s{$skill}.skill", $skill))
                ->selectRaw("COALESCE(s{$skill}.level, known.{$column}) as {$column}");
        }

        return $q;
    }
}
