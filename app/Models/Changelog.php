<?php

namespace App\Models;

use Database\Factories\ChangelogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Uma versão publicada no Changelog (cliente ou servidor), com a lista de alterações (uma por linha). */
class Changelog extends Model
{
    /** @use HasFactory<ChangelogFactory> */
    use HasFactory;

    /** Categoria => [nome, ícone, explicação]. */
    public const TYPES = [
        'client' => ['Client', 'monitor-down', 'Changes to the game client.'],
        'server' => ['Server', 'server', 'Changes applied to the game world during a server save.'],
    ];

    /** Situação no painel. */
    public const STATUSES = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** Mais recente primeiro; na mesma data, a versão criada por último. */
    public function scopeNewest(Builder $query): Builder
    {
        return $query->latest('published_at')->latest('id');
    }

    /**
     * Alterações, uma por linha (linhas vazias ignoradas).
     *
     * @return list<string>
     */
    public function items(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->entries)), fn ($line) => $line !== ''));
    }

    /** @return array<string, string> categoria => nome (para selects e filtros) */
    public static function typeOptions(): array
    {
        return array_map(fn ($type) => $type[0], self::TYPES);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function typeIcon(): string
    {
        return self::TYPES[$this->type][1] ?? 'file-text';
    }

    /** Data de publicação por extenso curto ("08 de dez. de 2026"). */
    public function dateLabel(): string
    {
        return $this->published_at?->setTimezone(config('app.timezone'))->locale('en')->translatedFormat('M j, Y') ?? '—';
    }

    public function status(): string
    {
        return match (true) {
            $this->published_at === null => 'draft',
            $this->published_at->isFuture() => 'scheduled',
            default => 'published',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status()];
    }

    public function statusVariant(): string
    {
        return ['draft' => 'neutral', 'scheduled' => 'warning', 'published' => 'success'][$this->status()];
    }
}
