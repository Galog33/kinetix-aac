<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Casas do jogo para o painel: lista, resumo e mudança de dono. Num mundo do Kinetix elas vêm de KinetixHouses e a
 * mudança de dono fica desligada, porque só o servidor grava lá; o resto deste texto é da tabela `houses` do Canary.
 *
 * Mudar de dono segue o caminho do próprio Canary: grava `new_owner` (0 = despejar, id = novo dono, -1 = nada
 * pendente) e o servidor aplica na próxima reinicialização, levando os itens da casa para o depot do dono atual.
 * Isso só acontece com `togglehouseTransferOnRestart = true` no config.lua.
 */
class Houses
{
    /** Filtros da lista: chave => nome. */
    public const FILTERS = [
        '' => 'Todas',
        'rented' => 'Alugadas',
        'free' => 'Livres',
        'auction' => 'Em leilão',
        'pending' => 'Mudança marcada',
        'warnings' => 'Aluguel atrasado',
        'inactive' => 'Dono quase perdendo',
    ];

    /** Colunas que ordenam a lista: chave => coluna. */
    public const SORTS = ['name' => 'houses.name', 'size' => 'houses.size', 'rent' => 'houses.rent', 'paid' => 'houses.paid', 'login' => 'owner.lastlogin'];

    /** Avisa "quase perdendo" quando faltam estes dias para o dono perder a casa por inatividade. */
    public const INACTIVE_WARNING_DAYS = 7;

    public static function db(): Connection
    {
        return DB::connection('canary');
    }

    /**
     * Regras do servidor que mudam o que a tela mostra (lidas uma vez por requisição).
     *
     * @return array{blocked: ?string, loseAfterDays: int, rentPeriod: string, guildPages: bool} blocked: por que o painel não muda o dono (null = muda); guildPages: as guildas daqui têm página no site
     */
    public static function settings(): array
    {
        return once(fn () => GameWorld::database() !== null ? [
            'blocked' => __('Neste mundo, só o servidor do jogo muda o dono de uma casa. Para dar ou tirar uma casa, entre nela e use o comando /owner.'),
            'loseAfterDays' => KinetixConfig::houseRules(Worlds::default())['daysAway'],
            'rentPeriod' => 'por mês',
            'guildPages' => false,
        ] : [
            'blocked' => strtolower((string) (CanaryWorld::configValue('togglehouseTransferOnRestart') ?? 'true')) !== 'false' ? null
                : __('O config.lua do servidor está com togglehouseTransferOnRestart = false. Com isso, despejar e transferir só funcionam dentro do jogo.'),
            'loseAfterDays' => max(0, (int) (CanaryWorld::configValue('houseLoseAfterInactivity') ?? 0)),
            'rentPeriod' => match (strtolower((string) CanaryWorld::configValue('houseRentPeriod'))) {
                'daily' => 'por dia', 'weekly' => 'por semana', 'yearly' => 'por ano', 'never' => 'sem aluguel', default => 'por mês',
            },
            'guildPages' => true,
        ]);
    }

    /**
     * Números do topo da tela.
     *
     * @return array{total: int, rented: int, free: int, auction: int, pending: int, warnings: int, inactive: ?int}
     */
    public static function summary(): array
    {
        if ($houses = self::own()) {
            return [
                'total' => $houses->count(),
                'rented' => $houses->where('owner', '>', 0)->count(),
                'free' => $houses->where('owner', 0)->count(),
                'auction' => $houses->filter(self::matches('auction'))->count(),
                'pending' => $houses->filter(self::matches('pending'))->count(),
                'warnings' => $houses->filter(self::matches('warnings'))->count(),
                'inactive' => self::settings()['loseAfterDays'] > 0 ? $houses->filter(self::matches('inactive'))->count() : null,
            ];
        }

        $row = self::db()->table('houses')->selectRaw(
            'COUNT(*) total, SUM(CASE WHEN owner > 0 THEN 1 ELSE 0 END) rented, SUM(CASE WHEN bidder > 0 THEN 1 ELSE 0 END) auction,'
            .' SUM(CASE WHEN new_owner >= 0 THEN 1 ELSE 0 END) pending, SUM(CASE WHEN owner > 0 AND warnings > 0 THEN 1 ELSE 0 END) warnings'
        )->first();

        return [
            'total' => (int) $row->total,
            'rented' => (int) $row->rented,
            'free' => (int) $row->total - (int) $row->rented,
            'auction' => (int) $row->auction,
            'pending' => (int) $row->pending,
            'warnings' => (int) $row->warnings,
            'inactive' => ($limit = self::inactiveSince()) !== null ? self::base()->where('owner.lastlogin', '<', $limit)->count() : null,
        ];
    }

    /**
     * Lista filtrada e ordenada.
     *
     * @param  array{filter: string, town: ?int, search: string, sort: string, dir: string}  $f
     */
    public static function paginate(array $f, int $perPage = 30): LengthAwarePaginator
    {
        if ($houses = self::own()) {
            return self::paginateOwn($houses, $f, $perPage);
        }

        $query = self::base()
            ->when($f['town'], fn (Builder $q, int $town) => $q->where('houses.town_id', $town))
            ->when($f['search'] !== '', function (Builder $q) use ($f) {
                $like = '%'.addcslashes($f['search'], '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('houses.name', 'like', $like)->orWhere('owner.name', 'like', $like));
            });

        match ($f['filter']) {
            'rented' => $query->where('houses.owner', '>', 0),
            'free' => $query->where('houses.owner', 0),
            'auction' => $query->where('houses.bidder', '>', 0),
            'pending' => $query->where('houses.new_owner', '>=', 0),
            'warnings' => $query->where('houses.owner', '>', 0)->where('houses.warnings', '>', 0),
            'inactive' => $query->where('owner.lastlogin', '<', self::inactiveSince() ?? 0),
            default => null,
        };

        return $query->orderBy(self::SORTS[$f['sort']] ?? 'houses.name', $f['dir'] === 'desc' ? 'desc' : 'asc')->orderBy('houses.id')
            ->paginate($perPage)->withQueryString()->through(self::decorate(...));
    }

    /** Uma casa com dono, cidade, guilda, quem deu o lance e quem vai receber. */
    public static function find(int $id): ?object
    {
        if ($houses = self::own()) {
            return $houses->get($id);
        }

        $house = self::base()->where('houses.id', $id)
            ->leftJoin('guilds', 'guilds.id', '=', 'houses.guildid')
            ->leftJoin('players as next', 'next.id', '=', 'houses.new_owner')
            ->addSelect(['guilds.name as guild_name', 'next.name as new_owner_name', 'next.account_id as new_owner_account'])
            ->first();

        return $house ? self::decorate($house) : null;
    }

    /** Situação da casa para o selo: [texto, variante do <x-badge>]. */
    public static function status(object $house): array
    {
        return match (true) {
            (int) $house->new_owner === 0 => ['Despejo marcado', 'danger'],
            (int) $house->new_owner > 0 => ['Transferência marcada', 'warning'],
            (int) $house->bidder > 0 && (int) $house->owner === 0 => ['Em leilão', 'info'],
            (int) $house->state === 3 => ['Leilão de transferência', 'info'],
            (int) $house->state === 4 => ['Mudança do dono', 'warning'],
            isset($house->next_name) => $house->next_accepted ? ['Transferência aceita', 'warning'] : ['Oferecida a outro', 'info'],
            ($house->leaves_at ?? 0) > 0 => ['Dono vai sair', 'warning'],
            (int) $house->owner > 0 => ['Alugada', 'success'],
            default => ['Livre', 'neutral'],
        };
    }

    /** Dias até o dono perder a casa por inatividade (negativo = já passou, null = regra desligada ou sem dono). */
    public static function daysUntilLost(object $house): ?int
    {
        $days = self::settings()['loseAfterDays'];
        if ($days === 0 || ! $house->owner_lastlogin) {
            return null;
        }
        if (GameWorld::database() !== null) {
            // A guildhall é da guilda inteira, e o servidor não conta a ausência de quem lidera.
            return $house->guildhall ? null : $days - intdiv(time() - KinetixHouses::presentSince($house), 86400);
        }

        return $days - intdiv(time() - (int) $house->owner_lastlogin, 86400);
    }

    /**
     * Marca o novo dono para a próxima reinicialização: 0 = despejar, id do personagem = transferir, -1 = desmarcar.
     * Só grava se a casa ainda estiver como a equipe viu (mesmo dono e mesma mudança pendente).
     */
    public static function setNewOwner(object $house, int $newOwner): bool
    {
        return self::db()->table('houses')->where('id', $house->id)->where('owner', $house->owner)->where('new_owner', $house->new_owner)
            ->update(['new_owner' => $newOwner]) === 1;
    }

    /**
     * Personagem que pode receber a casa: existe, não está excluído e não tem outra casa (nem vai receber uma).
     *
     * @return array{0: ?object, 1: ?string} [personagem, erro]
     */
    public static function receiver(string $name, object $house): array
    {
        $player = self::db()->table('players')->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])
            ->first(['id', 'name', 'account_id', 'deletion']);
        if (! $player || (int) $player->deletion !== 0) {
            return [null, 'Personagem não encontrado.'];
        }
        if ((int) $player->id === (int) $house->owner) {
            return [null, 'Este personagem já é o dono da casa.'];
        }
        $other = self::db()->table('houses')->where('id', '!=', $house->id)
            ->where(fn (Builder $q) => $q->where('owner', $player->id)->orWhere('new_owner', $player->id))->value('name');
        if ($other) {
            return [null, "{$player->name} já tem (ou vai receber) a casa {$other}."];
        }

        return [$player, null];
    }

    /**
     * Cidades que têm casa.
     *
     * @return array<int, string>
     */
    public static function towns(): array
    {
        if ($houses = self::own()) {
            return $houses->mapWithKeys(fn (object $house) => [$house->town_id => $house->town_name ?? __('Cidade :id', ['id' => $house->town_id])])->sort()->all();
        }

        return self::db()->table('towns')->whereIn('id', self::db()->table('houses')->select('town_id'))->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Casas de um mundo do Kinetix já com o selo, ou null se o mundo é do Canary. */
    private static function own(): ?Collection
    {
        $world = GameWorld::database();

        return $world === null ? null : once(fn () => KinetixHouses::all($world)->map(self::decorate(...)));
    }

    /** O filtro da lista para as casas do Kinetix. */
    private static function matches(string $filter): \Closure
    {
        return match ($filter) {
            'rented' => fn (object $house) => $house->owner > 0,
            'free' => fn (object $house) => $house->owner === 0,
            'auction' => fn (object $house) => $house->bidder > 0,
            'pending' => fn (object $house) => $house->leaves_at > 0,
            'warnings' => fn (object $house) => $house->owner > 0 && $house->warnings > 0,
            'inactive' => fn (object $house) => $house->days_until_lost !== null && $house->days_until_lost <= self::INACTIVE_WARNING_DAYS,
            default => fn () => true,
        };
    }

    /** @param  array{filter: string, town: ?int, search: string, sort: string, dir: string}  $f */
    private static function paginateOwn(Collection $houses, array $f, int $perPage): LengthAwarePaginator
    {
        $needle = mb_strtolower($f['search']);
        $column = ['size' => 'size', 'rent' => 'rent', 'paid' => 'paid', 'login' => 'owner_lastlogin'][$f['sort']] ?? 'name';
        $found = $houses->filter(self::matches($f['filter']))
            ->filter(fn (object $house) => ! $f['town'] || $house->town_id === $f['town'])
            ->filter(fn (object $house) => $needle === '' || str_contains(mb_strtolower($house->name.'|'.$house->owner_name), $needle))
            ->sortBy([[$column, $f['dir'] === 'desc' ? 'desc' : 'asc'], ['id', 'asc']])->values();
        $page = Paginator::resolveCurrentPage();

        return (new Paginator($found->forPage($page, $perPage)->values(), $found->count(), $perPage, $page, ['path' => Paginator::resolveCurrentPath()]))->withQueryString();
    }

    /** Junta à linha o selo de situação (status) e os dias até perder por inatividade (days_until_lost). */
    private static function decorate(object $house): object
    {
        $house->status = self::status($house);
        $house->days_until_lost = self::daysUntilLost($house);

        return $house;
    }

    /** Casa com dono e cidade, para lista e detalhe. */
    private static function base(): Builder
    {
        return self::db()->table('houses')
            ->leftJoin('players as owner', 'owner.id', '=', 'houses.owner')
            ->leftJoin('towns', 'towns.id', '=', 'houses.town_id')
            ->select([
                'houses.*', 'towns.name as town_name', 'owner.name as owner_name', 'owner.account_id as owner_account',
                'owner.level as owner_level', 'owner.vocation as owner_vocation', 'owner.lastlogin as owner_lastlogin',
            ]);
    }

    /** Login mais antigo que ainda não está "quase perdendo" (null = regra de inatividade desligada). */
    private static function inactiveSince(): ?int
    {
        $days = self::settings()['loseAfterDays'];

        return $days > 0 ? time() - max(0, $days - self::INACTIVE_WARNING_DAYS) * 86400 : null;
    }
}
