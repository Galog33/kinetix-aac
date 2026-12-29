<?php

namespace App\Models\Canary;

use App\Support\GameWorld;
use Illuminate\Database\Eloquent\Builder;

class Player extends CanaryModel
{
    protected $table = 'players';

    /** Com o que o jogo sabe do personagem (nível, vocação, roupa…), mesmo quando o mundo tem banco próprio. Só para ler. */
    public function scopePlayed(Builder $query): void
    {
        if (GameWorld::database() !== null) {
            $query->fromSub(GameWorld::characters(), 'players');
        }
    }

    public function getVocationNameAttribute(): string
    {
        return config('ot.vocations')[$this->vocation] ?? 'Desconhecida';
    }
}
