<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pendência na conta: a equipe pede, o jogador resolve pelo site. Crie, resolva e cancele sempre por
 * App\Support\AccountRequirements (auditoria, e-mail e consequências ficam lá).
 */
class AccountRequirement extends Model
{
    /** Tipo => [nome, ícone, o que acontece se o prazo vencer]. */
    public const TYPES = [
        'rename_character' => ['Change character name', 'pencil-line', 'The character is blocked by namelock and does not enter the game until it changes.'],
        'acknowledge_warning' => ['Warning', 'triangle-alert', 'It is registered as unconfirmed in the account history.'],
        'enable_two_factor' => ['Enable two-step verification', 'shield-check', 'Nothing is blocked: it is recorded as unfulfilled.'],
    ];

    /** Prazos para o jogador resolver: dias => rótulo. */
    public const DUE_DAYS = [1 => '1 day', 3 => '3 days', 7 => '7 days', 14 => '14 days', 30 => '30 days'];

    public const STATUSES = ['pending' => 'Pending', 'done' => 'Resolvida', 'cancelled' => 'Cancelled'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'expired_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'cancelled_by');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', 'pending');
    }

    /** Pendentes com o prazo já vencido. */
    public function scopeOverdue(Builder $query): void
    {
        $query->where('status', 'pending')->where('due_at', '<', now());
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isOverdue(): bool
    {
        return $this->isPending() && $this->due_at->isPast();
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function typeIcon(): string
    {
        return self::TYPES[$this->type][1] ?? 'circle-alert';
    }

    public function consequence(): string
    {
        return self::TYPES[$this->type][2] ?? '';
    }

    public function statusLabel(): string
    {
        if ($this->isOverdue()) {
            return 'Vencida';
        }

        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusVariant(): string
    {
        return match (true) {
            $this->isOverdue() => 'danger',
            $this->status === 'pending' => 'warning',
            $this->status === 'done' => 'success',
            default => 'neutral',
        };
    }
}
