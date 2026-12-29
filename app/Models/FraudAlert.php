<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alerta do antifraude. Crie sempre com FraudAlert::raise(): a mesma situação (fingerprint) não vira dois alertas.
 */
class FraudAlert extends Model
{
    /** Regra => nome para a equipe. */
    public const RULES = [
        'credit_missing' => 'Order paid without credit in the statement',
        'credit_orphan' => 'Store credit without paid request',
        'credit_duplicate' => 'Request credited more than once',
        'new_account_transfer' => 'New account receiving many coins',
        'transfer_funnel' => 'Several accounts sending coins to a',
        'buy_then_transfer' => 'Comprou e transferiu logo em seguida',
        'staff_large_adjust' => 'Large adjustment of coins by the staff',
        'staff_related_adjust' => 'Staff gave coins to account connected to her',
        'bazaar_shared_ip' => 'Lance no Bazaar do mesmo IP do vendedor',
        'dispute' => 'Dispute payment in Stripe',
        'account_takeover' => 'Moved account from a new network',
        'password_known' => 'Right password and wrong 2FA code',
        'login_stuffing' => 'An IP trying to get into a lot of accounts',
        'login_attack' => 'Multiple IPs trying to get into an account',
        'staff_new_network' => 'Staff entering a new network',
        'new_country' => 'Login of a new country',
        'shared_login_ip' => 'Many accounts in the same IP',
    ];

    /** Regras de App\Support\LoginDetector: quem atende a conta também vê estas na ficha dela. */
    public const LOGIN_RULES = ['account_takeover', 'password_known', 'login_stuffing', 'login_attack', 'staff_new_network', 'new_country', 'shared_login_ip'];

    public const SEVERITIES = ['danger' => 'Grave', 'warning' => 'Warning', 'info' => 'Conferir'];

    public const STATUSES = ['open' => 'Open', 'resolved' => 'Resolvido', 'dismissed' => 'Falso positivo'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['details' => 'array', 'handled_at' => 'datetime'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'handled_by');
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('status', 'open');
    }

    /**
     * Cria o alerta se essa situação ainda não gerou um. Devolve null quando já existia.
     *
     * @param  array<string, string|int>  $details  rótulo => valor, mostrados na tela
     */
    public static function raise(string $rule, string $key, ?int $accountId, string $severity, string $title, array $details = []): ?self
    {
        $alert = self::firstOrCreate(['fingerprint' => mb_substr("{$rule}:{$key}", 0, 150)], [
            'rule' => $rule, 'account_id' => $accountId, 'severity' => $severity,
            'title' => mb_substr($title, 0, 255), 'details' => $details,
        ]);

        return $alert->wasRecentlyCreated ? $alert : null;
    }

    public function ruleLabel(): string
    {
        return self::RULES[$this->rule] ?? $this->rule;
    }

    public function severityLabel(): string
    {
        return self::SEVERITIES[$this->severity] ?? $this->severity;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
