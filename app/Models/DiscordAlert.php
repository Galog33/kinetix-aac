<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Alerta já enviado ao canal da equipe no Discord. Crie por App\Support\DiscordAlerts. */
class DiscordAlert extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public const KINDS = [
        'world_down' => '♪ World out of the air ♪',
        'uncredited' => 'Request paid without credit',
        'late_ticket' => 'Ticket out of date',
        'fraud' => 'Alerta grave de fraude',
        'coin_approval' => 'Adjustment of coins waiting for approval',
        'reports' => 'Cumulative complaints',
        'test' => 'Test message',
    ];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }
}
