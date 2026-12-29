<?php

namespace App\Models\Canary;

use App\Support\GameWorld;
use Illuminate\Database\Eloquent\Builder;

/** Quem está no jogo agora, no banco que o mundo usar. Só para ler. */
class PlayerOnline extends CanaryModel
{
    protected $table = 'players_online';

    protected $primaryKey = 'player_id';

    public $incrementing = false;

    public function newQuery(): Builder
    {
        return parent::newQuery()->fromSub(GameWorld::online(), 'players_online');
    }
}
