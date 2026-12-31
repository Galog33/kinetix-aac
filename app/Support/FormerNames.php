<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Nome antigo de um personagem que trocou de nome: por 6 meses ninguém o usa, nem o próprio dono, e a busca de
 * personagem ainda o encontra. Nome trocado por ordem da equipe fica reservado, mas não aparece (`hidden`).
 * O servidor Kinetix segue a mesma regra na troca comprada na Store (crates/kinetix-db/src/purchase.rs, `rename`).
 */
class FormerNames
{
    public const MONTHS = 6;

    public static function isReserved(string $name): bool
    {
        return self::reserved($name)->exists();
    }

    /** Personagem que se chamava assim, ou null se o nome não pode ser mostrado. */
    public static function playerId(string $name): ?int
    {
        $id = self::reserved($name)->where('hidden', 0)->value('player_id');

        return $id === null ? null : (int) $id;
    }

    /** @return Collection<int, string> */
    public static function of(int $playerId): Collection
    {
        return self::table()->where('player_id', $playerId)->where('hidden', 0)->where('reserved_until', '>', now()->timestamp)
            ->orderByDesc('reserved_until')->pluck('name');
    }

    /** Troca o nome no banco e reserva o antigo. Quem chama já conferiu o novo com CharacterCreator::nameError. */
    public static function rename(int $playerId, string $newName, bool $hideOld): void
    {
        $db = DB::connection('canary');
        $db->transaction(function () use ($db, $playerId, $newName, $hideOld) {
            $oldName = (string) $db->table('players')->where('id', $playerId)->lockForUpdate()->value('name');
            self::table()->whereRaw('LOWER(name) = ?', [strtolower($newName)])->delete();
            if (strcasecmp($oldName, $newName) !== 0) {
                self::table()->updateOrInsert(['name' => $oldName], [
                    'player_id' => $playerId, 'reserved_until' => now()->addMonthsNoOverflow(self::MONTHS)->timestamp, 'hidden' => $hideOld,
                ]);
            }
            $db->table('players')->where('id', $playerId)->update(['name' => $newName]);
        });
    }

    private static function reserved(string $name)
    {
        return self::table()->whereRaw('LOWER(name) = ?', [strtolower($name)])->where('reserved_until', '>', now()->timestamp);
    }

    private static function table()
    {
        return DB::connection('canary')->table('player_former_names');
    }
}
