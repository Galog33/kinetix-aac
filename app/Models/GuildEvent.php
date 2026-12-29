<?php

namespace App\Models;

use App\Support\Guilds;
use Illuminate\Database\Eloquent\Model;

/**
 * Evento do registro da guilda (docs/guildas.md, etapa 8). Só o que passa pelo site: o que acontece dentro do jogo
 * (fim de guerra por kills ou por tempo, banco) não entra aqui.
 *
 * `actor` = personagem que fez a ação, `target` = personagem ou guilda afetada, `detail` = rank, limites da guerra etc.
 * Guerras geram dois eventos: o tipo normal na guilda que agiu e o tipo `*_by` na outra guilda.
 */
class GuildEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    /** Tipo => [ícone do Lucide, texto com {actor}, {target} e {detail}]. */
    public const TYPES = [
        'created' => ['flag', '{actor} founded the guild.'],
        'invited' => ['mail', '{actor} convidou {target}.'],
        'invite_cancelled' => ['mail-x', '{actor} cancelled {target}\'s invitation.'],
        'invite_declined' => ['mail-x', '{target} declined the invitation.'],
        'joined' => ['user-plus', '{target} entered the guild.'],
        'application_accepted' => ['user-check', '{target} entered the guild (application accepted by {actor}).'],
        'application_rejected' => ['user-x', '{actor} recusou a candidatura de {target}.'],
        'applications_opened' => ['door-open', '{actor} abriu as candidaturas.'],
        'applications_closed' => ['door-closed', '{actor} fechou as candidaturas.'],
        'left' => ['log-out', '{target} came out of the guild.'],
        'kicked' => ['user-minus', '{actor} expulsou {target}.'],
        'rank_changed' => ['arrow-up-down', '{actor} mudou o rank de {target} para {detail}.'],
        'rank_created' => ['plus', '{actor} criou o rank {detail}.'],
        'rank_deleted' => ['trash-2', '{actor} apagou o rank {detail}.'],
        'ranks_renamed' => ['pencil', '{actor} renomeou os ranks.'],
        'profile' => ['file-pen', '{actor} edited the guild profile.'],
        'logo' => ['image', '{actor} trocou o logo.'],
        'logo_removed' => ['image-off', '{actor} removeu o logo.'],
        'moderated' => ['shield-alert', 'The server staff {detail}.'],
        'leadership' => ['crown', '{actor} passed the lead to {target}.'],
        'war_declared' => ['swords', '{actor} declared war against {target} ({detail}.'],
        'war_declared_by' => ['swords', '{target} declared war against the guild ({detail}).'],
        'war_accepted' => ['swords', '{actor} accepted the war against {target}.'],
        'war_accepted_by' => ['swords', '{target} accepted the war.'],
        'war_declined' => ['shield-off', '{actor} refused the war of {target}.'],
        'war_declined_by' => ['shield-off', '{target} refused the war.'],
        'war_cancelled' => ['shield-off', '{actor} canceled the war invitation to {target}.'],
        'war_cancelled_by' => ['shield-off', '{target} canceled the war invitation.'],
        'war_surrendered' => ['flag-off', '{actor} yielded the guild in the war against {target}.'],
        'war_surrendered_by' => ['trophy', 'The guild won the war.'],
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** Grava um evento. Sem `$actor`, usa o personagem de maior rank da conta logada na guilda. */
    public static function record(int $guildId, string $type, ?string $target = null, ?string $detail = null, ?string $actor = null): self
    {
        $actor ??= auth()->id() ? Guilds::actorName($guildId, (int) auth()->id()) : null;

        return static::create(['guild_id' => $guildId, 'type' => $type, 'actor' => $actor, 'target' => $target, 'detail' => $detail]);
    }

    public function icon(): string
    {
        return self::TYPES[$this->type][0] ?? 'circle';
    }

    public function text(): string
    {
        return strtr(self::TYPES[$this->type][1] ?? $this->type, [
            '{actor}' => $this->actor ?? 'Someone.',
            '{target}' => (string) $this->target,
            '{detail}' => (string) $this->detail,
        ]);
    }
}
