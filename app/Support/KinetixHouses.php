<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Casas de um mundo do Kinetix, com os nomes de coluna do Canary para as telas do painel. Nome, cidade, tamanho e
 * aluguel vêm do arquivo de casas do mapa; dono, leilão e aluguel pago, do banco do mundo. O site só lê.
 */
class KinetixHouses
{
    /** Desde quando os dias sem entrar contam de novo, se o mundo ficou fechado (world_data). */
    private const REOPENED = 'houses.reopened';

    /** @return Collection<int, object> número da casa => casa */
    public static function all(string $world): Collection
    {
        $db = DB::connection('canary');
        $records = $db->table("{$world}.houses")->get([
            'id', 'owner_id', 'guild_id', 'paid_until', 'warnings', 'due', 'offer_by', 'offer_price', 'offer_accepted',
        ])->keyBy('id');
        $people = self::people($records);
        $seen = self::lastSeen($world, $people->pluck('account_id')->unique()->all());
        $guilds = $db->table("{$world}.guilds")->whereIn('id', $records->pluck('guild_id')->filter()->unique()->all())->pluck('name', 'id');
        $towns = GameWorld::towns();

        return self::plans()->map(function (array $plan, int $id) use ($records, $people, $seen, $guilds, $towns) {
            $record = $records[$id] ?? null;
            $owner = $people[$record->owner_id ?? 0] ?? null;
            $other = $people[$record->offer_by ?? 0] ?? null;
            $due = (int) ($record->due ?? 0);

            return (object) [
                'id' => $id, 'name' => $plan['name'], 'town_id' => $plan['town_id'], 'town_name' => $towns[$plan['town_id']] ?? null,
                'size' => $plan['size'], 'beds' => $plan['beds'], 'rent' => $plan['rent'], 'guildhall' => $plan['guildhall'],
                'owner' => (int) ($record->owner_id ?? 0), 'owner_name' => $owner->name ?? null, 'owner_account' => $owner->account_id ?? null,
                'owner_level' => $owner->level ?? null, 'owner_vocation' => $owner->vocation ?? null,
                'owner_lastlogin' => $owner ? ($seen[$owner->account_id] ?? 0) : null,
                'paid' => (int) ($record->paid_until ?? 0), 'warnings' => (int) ($record->warnings ?? 0),
                'guild_name' => $guilds[$record->guild_id ?? 0] ?? null,
                // Sem dono, a oferta é o maior lance do leilão; com dono, é de quem vai receber a casa.
                'bidder' => $owner ? 0 : (int) ($record->offer_by ?? 0), 'bidder_name' => $owner ? null : ($other->name ?? null),
                'highest_bid' => $owner ? 0 : (int) ($record->offer_price ?? 0), 'bid_end_date' => $owner ? 0 : $due,
                'leaves_at' => $owner ? $due : 0, 'next_name' => $owner ? ($other->name ?? null) : null,
                'next_price' => $owner ? (int) ($record->offer_price ?? 0) : 0, 'next_accepted' => $owner && ($record->offer_accepted ?? false),
                // O painel não marca mudanças num mundo do Kinetix.
                'new_owner' => -1, 'new_owner_name' => null, 'state' => 0,
            ];
        });
    }

    /** Até quando a conta do dono é considerada presente: a última visita ou a reabertura do mundo, a mais nova. */
    public static function presentSince(object $house): int
    {
        return max((int) $house->owner_lastlogin, once(fn () => (int) GameWorld::worldData(self::REOPENED)));
    }

    /**
     * O que o mapa diz de cada casa. Sem o arquivo do mapa, serve o que o site já conhece.
     *
     * @return Collection<int, array{name: string, town_id: int, size: int, beds: int, rent: int, guildhall: bool}>
     */
    public static function plans(): Collection
    {
        $plans = KinetixConfig::houses(Worlds::default());

        return $plans ? collect($plans) : DB::connection('canary')->table('houses')->get(['id', 'name', 'town_id', 'size', 'beds', 'rent'])
            ->mapWithKeys(fn (object $row) => [(int) $row->id => [
                'name' => $row->name, 'town_id' => (int) $row->town_id, 'size' => (int) $row->size,
                'beds' => (int) $row->beds, 'rent' => (int) $row->rent, 'guildhall' => false,
            ]]);
    }

    /** @return Collection<int, object> donos e interessados, pelo número do personagem */
    private static function people(Collection $records): Collection
    {
        $ids = $records->pluck('owner_id')->merge($records->pluck('offer_by'))->filter()->unique();

        return $ids->chunk(1000)->flatMap(fn (Collection $chunk) => GameWorld::characters()->whereIn('id', $chunk->all())
            ->get(['id', 'name', 'account_id', 'level', 'vocation']))->keyBy('id');
    }

    /**
     * Última visita de cada conta a este mundo, com qualquer personagem: é por conta que o servidor conta a ausência.
     *
     * @param  list<int>  $accounts
     * @return array<int, int> conta => data (unix)
     */
    private static function lastSeen(string $world, array $accounts): array
    {
        $seen = [];
        foreach (array_chunk($accounts, 1000) as $chunk) {
            $rows = DB::connection('canary')->table("{$world}.characters as own")->join('players', 'players.id', '=', 'own.id')
                ->whereIn('players.account_id', $chunk)->groupBy('players.account_id')
                ->selectRaw('players.account_id, MAX(own.last_login_at) as login, MAX(own.last_logout_at) as logout')->get();
            foreach ($rows as $row) {
                // O servidor grava as duas datas em UTC.
                $seen[(int) $row->account_id] = max(array_map(fn (?string $at) => $at === null ? 0 : (int) strtotime("{$at} UTC"), [$row->login, $row->logout]));
            }
        }

        return $seen;
    }
}
