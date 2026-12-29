<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conta congelada enquanto a equipe investiga (não é punição). Ativa enquanto `lifted_at` for null.
 * Crie e libere sempre por App\Support\AccountFreezes, que abre o ticket, derruba as sessões e grava a auditoria.
 */
class AccountFreeze extends Model
{
    /** Nível => [nome, o que bloqueia]. */
    public const LEVELS = [
        'full' => ['Total', 'It does not enter the game or do value actions on the site.'],
        'economy' => ['Economics only', 'You play normally, but you don\'t buy, you don\'t bid, you don\'t redeem codes, and you don\'t change your email.'],
    ];

    /** Prazos para a equipe revisar o caso: dias => rótulo. */
    public const REVIEW_DAYS = [1 => '1 day', 3 => '3 days', 7 => '7 days', 14 => '14 days', 30 => '30 days'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['review_at' => 'date', 'lifted_at' => 'datetime'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function frozenBy(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'frozen_by');
    }

    public function liftedBy(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'lifted_by');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('lifted_at');
    }

    /** Ativos cuja data de revisão já chegou: aparecem como pendência no painel. */
    public function scopeDueForReview(Builder $query): void
    {
        $query->whereNull('lifted_at')->where('review_at', '<=', today());
    }

    /** O congelamento ativo da conta, se houver. */
    public static function activeFor(int $accountId): ?self
    {
        return self::active()->where('account_id', $accountId)->latest('id')->first();
    }

    public function isActive(): bool
    {
        return $this->lifted_at === null;
    }

    /** Total: também barra o login no jogo. */
    public function blocksGame(): bool
    {
        return $this->level === 'full';
    }

    public function isDueForReview(): bool
    {
        return $this->isActive() && $this->review_at->lte(today());
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level][0] ?? $this->level;
    }

    public function levelDescription(): string
    {
        return self::LEVELS[$this->level][1] ?? '';
    }
}
