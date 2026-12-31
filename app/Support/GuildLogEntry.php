<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Uma linha do registro que o servidor do Kinetix guarda da guilda, no formato de App\Models\GuildEvent. */
class GuildLogEntry
{
    public readonly Carbon $created_at;

    /** Usado pelo painel da equipe para destacar as próprias ações, que no Kinetix não existem. */
    public readonly string $type;

    public function __construct(private readonly object $row)
    {
        $this->created_at = Carbon::createFromTimestamp((int) $row->happened_at)->setTimezone(config('app.timezone'));
        $this->type = "kinetix.{$row->kind}";
    }

    public function icon(): string
    {
        return match ((int) $this->row->kind) {
            1 => 'flag', 2, 8 => 'user-plus', 3 => 'log-out', 4, 9, 10, 35 => 'user-minus', 5 => 'mail', 6, 7 => 'mail-x',
            11, 12, 41 => 'arrow-up-down', 13 => 'tag', 14, 15, 32, 33, 34 => 'coins', 16 => 'plus', 17, 29, 39 => 'pencil', 18 => 'trash-2', 19 => 'crown',
            20, 21, 24, 28, 36 => 'swords', 22, 23 => 'shield-off', 25 => 'trophy', 26, 27 => 'flag-off', 30 => 'door-open', 31 => 'door-closed',
            37, 42, 43 => 'hourglass', 38 => 'calendar-plus', 40 => 'calendar-x',
            default => 'circle',
        };
    }

    /** Os números são os de GuildNewsKind no servidor (crates/kinetix-core/src/guild.rs). */
    public function text(): string
    {
        $with = [
            'who' => $this->row->who, 'whom' => $this->row->whom, 'detail' => $this->row->detail,
            'gold' => DisplayNumber::format((int) $this->row->gold),
        ];

        return match ((int) $this->row->kind) {
            1 => __(':who fundou a guilda.', $with),
            2 => __(':who entrou na guilda.', $with),
            3 => __(':who saiu da guilda.', $with),
            4 => __(':who expulsou :whom.', $with),
            5 => __(':who convidou :whom.', $with),
            6 => __(':who cancelou o convite de :whom.', $with),
            7 => __(':who recusou o convite.', $with),
            8 => __(':who se candidatou à guilda.', $with),
            9 => __(':who recusou a candidatura de :whom.', $with),
            10 => __(':who retirou a candidatura.', $with),
            11 => __(':who promoveu :whom para :detail.', $with),
            12 => __(':who rebaixou :whom para :detail.', $with),
            13 => __(':who mudou o título de :whom para “:detail”.', $with),
            14 => __(':who depositou :gold gold.', $with),
            15 => __(':who sacou :gold gold.', $with),
            16 => __(':who criou o rank :detail.', $with),
            17 => __(':who mudou o nome de um rank para :detail.', $with),
            18 => __(':who apagou o rank :detail.', $with),
            19 => __(':who é o novo líder da guilda.', $with),
            20 => __(':who: guerra declarada. Adversário: :whom.', $with),
            21 => __(':who: guerra aceita. Adversário: :whom.', $with),
            22 => __(':who: guerra recusada. Adversário: :whom.', $with),
            23 => __('A guerra contra :whom foi cancelada.', $with),
            24 => __('A guerra contra :whom começou. Pago: :gold gold.', $with),
            25 => __('A guerra contra :whom foi vencida. Recebido: :gold gold.', $with),
            26 => __('A guerra contra :whom foi perdida. Recebido: :gold gold.', $with),
            27 => __('A guerra contra :whom terminou empatada. Recebido: :gold gold.', $with),
            28 => __('A guerra contra :whom foi adiada: falta gold no banco de uma das guildas.', $with),
            29 => __(':who mudou a página da guilda.', $with),
            30 => __(':who abriu as candidaturas.', $with),
            31 => __(':who fechou as candidaturas.', $with),
            32 => __('Aluguel de :detail pago: :gold gold.', $with),
            33 => __(':who mandou :gold gold para a guilda :whom.', $with),
            34 => __('A guilda :whom mandou :gold gold.', $with),
            35 => __(':who foi excluído.', $with),
            36 => __(':who: outros termos propostos para a guerra. Adversário: :whom.', $with),
            37 => __(':who mudou a promoção automática do cargo :detail.', $with),
            38 => __(':who anunciou o evento :detail.', $with),
            39 => __(':who mudou o evento :detail.', $with),
            40 => __(':who cancelou o evento :detail.', $with),
            41 => __(':who foi promovido automaticamente para :detail.', $with),
            42 => __(':who desligou a promoção automática de :whom.', $with),
            43 => __(':who ligou a promoção automática de :whom.', $with),
            default => __('Mudança na guilda.'),
        };
    }
}
