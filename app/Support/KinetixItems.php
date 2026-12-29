<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Itens dos personagens lidos do banco do mundo no Kinetix (`World::$database`), nos lugares de ItemSearch::PLACES.
 * Lá todos os itens ficam numa tabela só: quem está dentro de outro aponta para ele, e só o de fora diz o lugar.
 * O site só lê: quem grava é o servidor do jogo.
 */
class KinetixItems
{
    private const STORE_INBOX_SLOT = 11;

    /** items.kept_in: 1 a 20 são as caixas do depot. */
    private const INBOX = 100;

    /** Baú de recompensas: não é um dos lugares da busca nem das cópias. */
    private const REWARD_CHEST = 101;

    /** Atributo dos itens comprados na Store. */
    private const STORE_ATTRIBUTE = 'store_time';

    /**
     * Unidades de cada personagem em cada lugar.
     *
     * @param  list<int>  $ids
     * @return array<int, array<string, int>> personagem => lugar => unidades
     */
    public static function amounts(string $world, array $ids): array
    {
        if (! $ids) {
            return [];
        }
        $db = DB::connection('canary');
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $place = 'CASE WHEN kept_in IS NULL THEN \'equipment\' WHEN kept_in = '.self::INBOX.' THEN \'inbox\' ELSE \'depot\' END';

        // Sobe de cada item até o de fora, que diz onde ele está.
        $rows = $db->select(<<<SQL
            WITH RECURSIVE way (character_id, units, container_id, kept_in) AS (
                SELECT character_id, CASE WHEN count > 0 THEN count ELSE 1 END, container_id, kept_in
                FROM {$world}.items WHERE character_id IS NOT NULL AND type_id IN ({$marks})
                UNION ALL
                SELECT way.character_id, way.units, holder.container_id, holder.kept_in
                FROM way JOIN {$world}.items AS holder ON holder.id = way.container_id
            )
            SELECT character_id, {$place} AS place, SUM(units) AS amount
            FROM way WHERE container_id IS NULL AND (kept_in IS NULL OR kept_in <> ?)
            GROUP BY character_id, place
            SQL, [...$ids, self::REWARD_CHEST]);

        $amounts = [];
        foreach ($rows as $row) {
            $amounts[(int) $row->character_id][$row->place] = (int) $row->amount;
        }
        foreach ($db->table("{$world}.character_stash")->whereIn('type_id', $ids)->groupBy('character_id')->selectRaw('character_id, SUM(amount) AS amount')->get() as $row) {
            $amounts[(int) $row->character_id]['stash'] = (int) $row->amount;
        }

        return $amounts;
    }

    /**
     * Itens de um personagem no formato das cópias (ItemSnapshot), sem os da Store. `sid` é o número único do item e
     * `attributes`, o texto JSON do banco.
     *
     * @return list<array{place: string, pid: int, sid: int, id: int, count: int, attributes: string}>
     */
    public static function of(string $world, int $player): array
    {
        [$items, $stash] = DB::connection('canary')->transaction(fn ($db) => [
            $db->table("{$world}.items")->where('character_id', $player)->orderBy('id')
                ->get(['id', 'container_id', 'kept_in', 'position', 'type_id', 'count', 'attributes'])->keyBy('id'),
            $db->table("{$world}.character_stash")->where('character_id', $player)->orderBy('type_id')->pluck('amount', 'type_id'),
        ]);

        $rows = [];
        foreach ($items as $item) {
            $outermost = $item;
            while ($outermost->container_id !== null && isset($items[$outermost->container_id])) {
                $outermost = $items[$outermost->container_id];
            }
            $kept = $outermost->kept_in === null ? null : (int) $outermost->kept_in;
            $inStoreInbox = $kept === null && (int) $outermost->position === self::STORE_INBOX_SLOT;
            $attributes = (string) $item->attributes;
            if ($inStoreInbox || $kept === self::REWARD_CHEST || isset(json_decode($attributes, true)[self::STORE_ATTRIBUTE])) {
                continue;
            }
            $rows[] = [
                'place' => match ($kept) {
                    null => 'equipment', self::INBOX => 'inbox', default => 'depot',
                },
                'pid' => 0, 'sid' => (int) $item->id, 'id' => (int) $item->type_id, 'count' => (int) $item->count, 'attributes' => $attributes,
            ];
        }
        foreach ($stash as $type => $amount) {
            $rows[] = ['place' => 'stash', 'pid' => 0, 'sid' => 0, 'id' => (int) $type, 'count' => (int) $amount, 'attributes' => ''];
        }

        return $rows;
    }

    /**
     * Quem destes personagens tem algum destes itens, e quais estão à venda no market.
     *
     * @param  list<int>  $players
     * @param  list<int>  $ids
     * @return array{held: list<array{int, int}>, selling: list<int>} held: pares [personagem, item]
     */
    public static function whoHas(string $world, array $players, array $ids): array
    {
        $db = DB::connection('canary');
        $held = [];
        foreach (['items', 'character_stash'] as $table) {
            foreach ($db->table("{$world}.{$table}")->whereIn('character_id', $players)->whereIn('type_id', $ids)->distinct()->get(['character_id', 'type_id']) as $row) {
                $held[] = [(int) $row->character_id, (int) $row->type_id];
            }
        }
        $selling = $db->table("{$world}.market_offers")->whereIn('character_id', $players)->where('sells', 1)->whereIn('type_id', $ids)
            ->distinct()->pluck('type_id')->map(fn ($id) => (int) $id)->all();

        return ['held' => $held, 'selling' => $selling];
    }
}
