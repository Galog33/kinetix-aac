<?php

namespace App\Models\Canary;

/**
 * Denúncia (Ctrl+R) ou relatório de bug feito dentro do jogo. O servidor grava; o site vira ticket
 * (App\Support\ServerReports) e marca `ticket_id`.
 */
class ServerReport extends CanaryModel
{
    protected $table = 'server_reports';

    /** report_type do cliente (REPORT_TYPE_* do Canary). */
    public const TYPE_NAME = 0;

    public const TYPE_STATEMENT = 1;

    public const TYPE_BOT = 2;

    public const TYPE_HIRELING = 3;

    public const TYPE_TEXT = 4;

    /** Como cada tipo de denúncia aparece para a equipe. */
    public const TYPES = [
        self::TYPE_NAME => 'Character name',
        self::TYPE_STATEMENT => 'Chat statement',
        self::TYPE_BOT => 'Bot or unauthorised program',
        self::TYPE_HIRELING => 'Hireling name',
        self::TYPE_TEXT => 'Text written (letter, book or sign)',
    ];

    /** REPORT_REASON_* do Canary: o motivo que o jogador escolheu na janela de denúncia. */
    public const REASONS = [
        0 => 'Improper name',
        1 => 'Badly formatted name',
        2 => 'Advertising name',
        3 => 'Inappropriate name',
        4 => 'Name that violates the rules',
        5 => 'Offensive statement',
        6 => 'Spam',
        7 => 'Propaganda in speech',
        8 => 'Improper speech in public channel',
        9 => 'Language not allowed in channel',
        10 => 'Disclosure of personal data',
        11 => 'Another violation of the rules',
        12 => 'Abuso de bug',
        13 => 'Unauthorised program',
        14 => 'Pretend to influence the staff',
        15 => 'Harassment to Homeowners',
        16 => 'Fake information to the staff',
        17 => 'Share or exchange account',
        18 => 'Account or data theft',
        19 => 'Attack on service',
        20 => 'Infringement of the service contract',
    ];

    /** bug_category do cliente (BUG_CATEGORY_* do Canary). */
    public const BUG_MAP = 0;

    public const BUG_TYPO = 1;

    public const BUG_TECHNICAL = 2;

    public const BUG_TYPES = [
        self::BUG_MAP => 'Map error',
        self::BUG_TYPO => 'Text error (digitation)',
        self::BUG_TECHNICAL => 'Technical problem',
        3 => 'Other',
    ];

    protected function casts(): array
    {
        return ['report_type' => 'integer', 'reason' => 'integer', 'bug_category' => 'integer', 'created_at' => 'integer'];
    }
}
