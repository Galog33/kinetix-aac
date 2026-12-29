<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Devolução de itens feita pela equipe. Crie com App\Support\ItemBackup::restore(). */
class ItemRestore extends Model
{
    /** Situação: chave => [nome, cor do selo, explicação]. */
    public const STATUSES = [
        'waiting' => ['Waiting for the player to enter', 'info', 'The items are in the inbox and appear at the next login.'],
        'delivered' => ['Entregue', 'success', 'The game has already loaded the items.'],
        'lost' => ['It didn\'t come', 'danger', 'The character was in the game and the save went over it.'],
        'undone' => ['Desfeita', 'neutral', 'The staff took the items before the player entered.'],
    ];

    /** Situações em que os itens contam como devolvidos. */
    public const GIVEN = ['waiting', 'delivered'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['items' => 'array', 'snapshot_taken_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    /** "2x boots of haste, 100x gold coin" */
    public function itemsText(): string
    {
        return implode(', ', array_map(fn (array $i) => "{$i['count']}x {$i['name']}", $this->items));
    }
}
