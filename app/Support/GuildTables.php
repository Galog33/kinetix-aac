<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * De onde vêm as guildas: das tabelas do Canary, que o site também muda, ou do banco do mundo no Kinetix, onde a
 * guilda é criada e cuidada dentro do jogo e o site só mostra.
 *
 * Como em GameWorld, as consultas daqui saem com os nomes de tabela e coluna do Canary. O Kinetix acrescenta:
 * - `guilds`: description, emblem, applications_open, is_active e ends_at (prazo para repor quem falta; 0 = nenhum);
 * - `guild_membership`: joined_at; `guild_ranks`: place (a ordem dos cargos);
 * - `guild_wars`: fee1, fee2, comment, accepted, outcome (GuildWars::OUTCOME_*), winner_id e prize.
 */
class GuildTables
{
    /** Datas do Kinetix são DATETIME em UTC; o site usa segundos desde 1970. Não depende do fuso da conexão. */
    private const UNIX = '(TO_DAYS(%1$s) - 719528) * 86400 + TIME_TO_SEC(%1$s)';

    /** As guildas deste mundo só mudam dentro do jogo? */
    public static function isReadOnly(): bool
    {
        return GameWorld::database() !== null;
    }

    /** Uma das tabelas de guilda, com o nome dela no Canary. */
    public static function from(string $table): Builder
    {
        $db = DB::connection('canary');

        return self::isReadOnly() ? $db->query()->fromSub(self::own($table), $table) : $db->table($table);
    }

    /** Liga uma tabela de guilda a uma consulta. */
    public static function join(Builder $query, string $table, string $first, string $second): Builder
    {
        return self::isReadOnly() ? $query->joinSub(self::own($table), $table, $first, '=', $second) : $query->join($table, $first, '=', $second);
    }

    /** Subconsulta com o total de membros, para `selectSub`; `$column` é a de guild_membership que liga a `$owner`. */
    public static function countMembers(string $column, string $owner): Builder
    {
        return self::from('guild_membership')->whereColumn("guild_membership.{$column}", $owner)->selectRaw('count(*)');
    }

    /** Registro da guilda no jogo (só no Kinetix): os últimos 30 dias, do mais novo para o mais antigo. */
    public static function log(int $guildId): Builder
    {
        return DB::connection('canary')->table(GameWorld::database().'.guild_log as log')->where('log.guild_id', $guildId)
            ->orderByDesc('log.id')->select(['log.id', 'log.kind', 'log.who', 'log.whom', 'log.gold', 'log.detail'])
            ->selectRaw(self::unix('log.happened_at').' as happened_at');
    }

    /**
     * O que a guilda anunciou no jogo (só no Kinetix), na ordem em que começa. O servidor apaga cada evento um dia
     * depois do início. Quem não é membro vê só os públicos.
     */
    public static function calendar(int $guildId, bool $isMember): Builder
    {
        return DB::connection('canary')->table(GameWorld::database().'.guild_events as event')->where('event.guild_id', $guildId)
            ->when(! $isMember, fn ($q) => $q->where('event.is_public', 1))
            ->orderBy('event.starts_at')->orderBy('event.id')
            ->select(['event.id', 'event.title', 'event.text', 'event.is_public', 'event.announced_by'])
            ->selectRaw(self::unix('event.starts_at').' as starts_at');
    }

    private static function unix(string $column): string
    {
        return sprintf(self::UNIX, $column);
    }

    private static function own(string $table): Builder
    {
        $world = GameWorld::database();
        $db = DB::connection('canary');

        return match ($table) {
            // Cada guilda tem um cargo de líder só, e nele uma pessoa; sem ninguém, os vice-líderes estão elegendo.
            'guilds' => $db->table("{$world}.guilds as g")
                ->leftJoin("{$world}.guild_ranks as top", fn ($join) => $join->on('top.guild_id', '=', 'g.id')->where('top.level', 3))
                ->leftJoin("{$world}.guild_members as head", 'head.rank_id', '=', 'top.id')
                ->select(['g.id', 'g.name', 'g.motto as motd', 'g.bank as balance', 'g.description', 'g.emblem', 'g.takes_applications as applications_open', 'g.is_active'])
                ->selectRaw('COALESCE(head.character_id, 0) as ownerid')
                ->selectRaw(self::unix('g.founded_at').' as creationdata')
                ->selectRaw('COALESCE('.self::unix('g.ends_at').', 0) as ends_at'),
            'guild_ranks' => $db->table("{$world}.guild_ranks")->select(['id', 'guild_id', 'name', 'level', 'place']),
            'guild_membership' => $db->table("{$world}.guild_members")->select(['character_id as player_id', 'guild_id', 'rank_id', 'nick'])
                ->selectRaw(self::unix('joined_at').' as joined_at'),
            'guild_invites' => $db->table("{$world}.guild_invitations")->select(['character_id as player_id', 'guild_id'])
                ->selectRaw(self::unix('invited_at').' as date'),
            'guild_wars' => $db->table("{$world}.guild_wars as w")
                ->select(['w.id', 'w.guild_id as guild1', 'w.enemy_id as guild2', 'w.guild_name as name1', 'w.enemy_name as name2', 'w.kill_limit as frags_limit',
                    'w.days as duration_days', 'w.guild_fee as fee1', 'w.enemy_fee as fee2', 'w.comment', 'w.is_accepted as accepted', 'w.outcome', 'w.winner_id', 'w.prize'])
                ->selectRaw(sprintf(
                    'CASE WHEN w.outcome IS NULL THEN CASE WHEN w.started_at IS NULL THEN %d ELSE %d END WHEN w.outcome = %d THEN %d WHEN w.started_at IS NULL THEN %d ELSE %d END as status',
                    GuildWars::INVITE, GuildWars::ACTIVE, GuildWars::OUTCOME_REFUSED, GuildWars::DECLINED, GuildWars::CANCELLED, GuildWars::ENDED,
                ))
                ->selectRaw(self::unix('COALESCE(w.started_at, w.offered_at)').' as started')
                ->selectRaw('COALESCE('.self::unix('w.ends_at').', 0) as ended'),
            'guildwar_kills' => $db->table("{$world}.guild_war_kills")->select(['id', 'war_id as warid', 'guild_id as killerguild', 'killer', 'victim as target'])
                ->selectRaw(self::unix('killed_at').' as time'),
        };
    }
}
