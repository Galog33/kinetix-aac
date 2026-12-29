<?php

namespace App\Models;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Support\World;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Uma ação da equipe (quem, o quê, em quem, por quê, de onde). Registro permanente: não pode ser alterado nem
 * apagado pelo site. Crie sempre com StaffAuditLog::record().
 */
class StaffAuditLog extends Model
{
    public const UPDATED_AT = null;

    /** Nome das ações para exibir. Ação nova = uma linha aqui (sem ela, aparece o código da ação). */
    public const ACTIONS = [
        'staff.grant' => 'Position in given staff',
        'staff.revoke' => 'Position in the staff withdrawn',
        'staff.update' => 'Position in the changed staff',
        'staff.permissions' => 'Permissions of an altered staff member',
        'account.view' => 'Open Account Sheet',
        'account.freeze' => 'Frozen account for analysis',
        'account.unfreeze' => 'Account released from analysis',
        'alerts.test' => 'Discord alerts test message',
        'note.create' => 'Internal note written to account',
        'note.delete' => 'Nota interna apagada',
        'account.sessions_end' => 'Account sessions closed',
        'account.password_reset' => 'Password exchange link sent by the staff',
        'account.2fa_disable' => 'Two-step verification off by the staff',
        'account.email_change' => 'E-mail account exchanged by the staff',
        'account.deletion_cancel' => 'Exclusion of the account cancelled by the staff',
        'players.rename' => 'Character renamed by the staff',
        'players.temple' => 'Character taken to the temple',
        'players.deletion_cancel' => 'Character deletion cancelled by the staff',
        'items.restore' => 'Items returned to character',
        'items.undo' => 'Undone Item Return',
        'players.ban' => 'Banned account',
        'players.unban' => 'Ban lifted',
        'players.ipban' => 'IP banished',
        'players.ipunban' => 'Dismissed IP',
        'players.namelock' => 'Blocked character name',
        'players.unnamelock' => 'Name lock removed',
        'requirement.create' => 'Pending created in the account',
        'requirement.cancel' => 'Pendence cancelled',
        'fraud.resolved' => 'Alerta de fraude resolvido',
        'fraud.dismissed' => 'Fraud alert marked as false positive',
        'news.create' => 'News created',
        'news.update' => 'News edited',
        'news.delete' => 'Deleted News',
        'changelog.create' => 'Created changelog version',
        'changelog.update' => 'Edited changelog version',
        'changelog.delete' => 'Deleted changelog version',
        'poll.create' => 'Created poll',
        'poll.update' => 'Edited poll',
        'poll.close' => 'Enquiry closed',
        'poll.delete' => 'Deleted poll',
        'ticket.reply' => 'Ticket respondido',
        'ticket.close' => 'Ticket closed',
        'ticket.reopen' => 'Ticket reaberto',
        'ticket.note' => 'Nota interna no ticket',
        'ticket.assign' => 'Ticket assigned',
        'ticket.category' => 'Changed ticket category',
        'ticket.priority' => 'Prioridade do ticket alterada',
        'ticket.unassign' => 'Ticket largado',
        'ticket.merge' => 'Tickets mesclados',
        'ticket.issue' => 'Ticket ligado a problema conhecido',
        'report.resolve' => 'Case closed',
        'issue.create' => 'Known problem published',
        'issue.update' => 'Problema conhecido editado',
        'issue.resolve' => 'Problema conhecido resolvido',
        'issue.delete' => 'Known problem excluded',
        'crash.delete' => 'Deleted client error report',
        'reply.create' => 'Can not open message',
        'reply.update' => 'Can not open message',
        'reply.delete' => 'Can not open message',
        'schedule.create' => 'Scheduled Event',
        'schedule.update' => 'Edited agenda event',
        'schedule.end' => 'Agenda event closed',
        'schedule.delete' => 'Deleted agenda event',
        'notice.create' => 'Notice of the published website',
        'notice.update' => 'Edited site notice',
        'notice.end' => 'Notice of the closed site',
        'notice.delete' => 'Deleted site notice',
        'names.add' => 'Forbidden name added',
        'names.remove' => 'Forbidden name withdrawn',
        'house.evict' => 'Marked eviction from home',
        'house.transfer' => 'Checked house transfer',
        'house.cancel' => 'Unscheduled house change',
        'guild.clear_description' => 'Description of deleted guild',
        'guild.clear_motd' => 'Message of the day deleted guild',
        'guild.remove_logo' => 'Guild logo removed',
        'guild.lock' => 'Locked guild profile',
        'guild.unlock' => 'Release guild profile',
        'guild.rename' => 'Renamed Guild',
        'guild.dissolve' => 'Dissolved Guild',
        'business.export' => 'Exported Business Report',
        'coins.adjust' => 'Coins ajustadas',
        'coins.export' => 'Extrato de coins exportado (CSV)',
        'coins.request' => 'Adjustment of coins request (waiting approval)',
        'coins.approve' => 'Approved coins adjustment',
        'coins.reject' => 'Coins adjustment refused',
        'coins.cancel' => 'Request for cancellation of coins',
        'order.credit' => 'Request credited by the staff',
        'order.export' => 'Pedidos exportados (CSV)',
        'code.create' => 'Rescue code created',
        'code.disable' => 'Rescue code disabled',
        'code.update' => 'Redeal code edited',
        'code.export' => 'Exported Codes (CSV)',
        'partner.approve' => 'Twitch Partner Approved',
        'partner.reject' => 'Twitch Partner Refused',
        'tutor.approve' => 'Approved tutor',
        'tutor.reject' => 'Application for guardian refused',
        'audit.export' => 'Log de auditoria exportado (CSV)',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['data' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The audit log cannot be changed.'));
        static::deleting(fn () => throw new LogicException('The audit log cannot be deleted.'));
    }

    /**
     * Registra uma ação. Sem `$actor`, usa a conta logada (ou nenhuma, quando roda pelo console).
     *
     * @param  array{type?: string, id?: int|null, label?: string|null}  $target
     * @param  array<string, mixed>  $data
     */
    public static function record(string $action, array $target = [], ?string $reason = null, array $data = [], ?World $world = null, ?Account $actor = null): self
    {
        $actor ??= auth()->user();
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return self::create([
            'account_id' => $actor?->id,
            'action' => $action,
            'world' => $world?->slug,
            'target_type' => $target['type'] ?? null,
            'target_id' => $target['id'] ?? null,
            'target_label' => $target['label'] ?? null,
            'reason' => $reason,
            'data' => $data ?: null,
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
        ]);
    }

    /** Grupos de ações (prefixo do código da ação → nome), para os filtros rápidos do log. */
    public const GROUPS = [
        'staff' => 'Team', 'account' => 'Accounts', 'players' => 'Players', 'items' => 'Items', 'coins' => 'Coins', 'order' => 'Payments', 'audit' => 'Auditoria',
        'code' => 'Codes', 'ticket' => 'Tickets', 'news' => 'News', 'changelog' => 'Changelog', 'poll' => 'Polls',
        'partner' => 'Parceiros', 'requirement' => 'Pendencies', 'fraud' => 'Antifraude', 'report' => 'Complaint', 'crash' => 'Client Errors', 'note' => 'Notas internas', 'notice' => 'Site Notices', 'schedule' => 'Agenda', 'reply' => 'Can not open message', 'names' => 'Forbidden Names', 'house' => 'Casas', 'guild' => 'Guilds', 'business' => 'Business reports',
    ];

    /** Ações que mexem em dinheiro, acesso ou punição: aparecem destacadas no log. */
    public const SENSITIVE = ['items.restore', 'staff.permissions', 'staff.grant', 'staff.revoke', 'staff.update', 'coins.adjust', 'coins.approve', 'order.credit', 'players.ban', 'players.unban', 'players.ipban', 'players.ipunban', 'players.namelock', 'players.unnamelock', 'account.freeze', 'account.unfreeze', 'account.2fa_disable', 'account.email_change', 'account.password_reset', 'house.evict', 'house.transfer', 'guild.rename', 'guild.dissolve'];

    /** Páginas do painel de cada tipo de alvo: [rota, parâmetro, permissão]. */
    private const TARGET_PAGES = [
        'account' => ['admin.players.show', 'account', 'players.view'],
        'ticket' => ['admin.tickets.show', 'ticket', 'tickets.reply'],
        'order' => ['admin.payments.show', 'order', 'payments.view'],
        'game_code' => ['admin.codes.show', 'code', 'codes.manage'],
        'poll' => ['admin.polls.show', 'poll', 'polls.manage'],
        'news' => ['admin.news.edit', 'news', 'news.manage'],
        'changelog' => ['admin.changelog.edit', 'changelog', 'news.manage'],
        'house' => ['admin.houses.show', 'house', 'players.view'],
        'guild' => ['admin.guilds.show', 'guild', 'players.view'],
    ];

    public function isSensitive(): bool
    {
        return in_array($this->action, self::SENSITIVE, true);
    }

    /**
     * Link para a página do alvo no painel, se existir e se a conta puder abrir.
     * Ações de exclusão não têm link: o alvo não existe mais.
     */
    public function targetUrl(?Account $viewer): ?string
    {
        $page = self::TARGET_PAGES[$this->target_type] ?? null;
        if (! $page || ! $this->target_id || (str_ends_with($this->action, '.delete') || $this->action === 'guild.dissolve') || ! $viewer?->can($page[2])) {
            return null;
        }

        return route($page[0], [$page[1] => $this->target_id]);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    /**
     * O campo `data` em linhas legíveis para a tabela do log (ex.: "Cargo" => "Suporte → Gamemaster").
     *
     * @return array<string, string>
     */
    public function details(): array
    {
        // Números internos (ex.: id da mensagem do ticket) não ajudam quem lê o log.
        $data = array_diff_key((array) $this->data, ['message_id' => true]);

        // Antes/depois do mesmo formato viram uma linha por campo ("Cargo: Suporte → Gamemaster").
        if (isset($data['from'], $data['to']) && is_array($data['from']) && is_array($data['to'])) {
            foreach (array_unique([...array_keys($data['from']), ...array_keys($data['to'])]) as $key) {
                $before = self::formatValue($key, $data['from'][$key] ?? null);
                $after = self::formatValue($key, $data['to'][$key] ?? null);
                $data["{$key}_change"] = $before === $after ? $after : "{$before} → {$after}";
            }
            unset($data['from'], $data['to']);
        } elseif (array_key_exists('from', $data) && array_key_exists('to', $data)) {
            // Número é saldo de coins; texto é o valor trocado (e-mail, nome de personagem).
            $data[is_string($data['to']) ? 'value_change' : 'balance'] = self::formatValue('from', $data['from']).' → '.self::formatValue('to', $data['to']);
            unset($data['from'], $data['to']);
        }

        return collect($data)
            ->mapWithKeys(fn ($value, string $key) => [
                self::DATA_LABELS[str_replace('_change', '', $key)] ?? $key => str_ends_with($key, '_change') || $key === 'balance' ? $value : self::formatValue($key, $value),
            ])
            ->all();
    }

    /** Nome dos campos de `data` para exibir. */
    private const DATA_LABELS = [
        'changed' => 'Campos alterados', 'role' => 'Cargo', 'extra' => 'Freed beyond the post', 'removed' => 'Tiradas do cargo', 'worlds' => 'Worlds', 'via' => 'Feito por',
        'options' => 'Options', 'votes' => 'Votes', 'results' => 'Result',
        'status' => 'Situation', 'type' => 'Type', 'published_at' => 'Published in', 'amount' => 'Quantity',
        'coin_type' => 'Coin type', 'balance' => 'Balance', 'count' => 'Codes created', 'max_uses' => 'Uses by code',
        'codes' => 'Codes', 'coins' => 'Coins creditadas', 'vip' => 'VIP creditado', 'filters' => 'Filters',
        'value' => 'Change', 'character' => 'Character', 'items' => 'Items', 'copy' => 'Copy used', 'town' => 'City', 'method' => 'Method', 'sessions' => 'Sessions closed',
        'duration' => 'Duration', 'ips' => 'IPs', 'level' => 'Level', 'review_at' => 'Review until', 'frozen_at' => 'Congelada em', 'due_at' => 'Time limit', 'starts_at' => 'Start', 'ends_at' => 'The End',
        'ticket_id' => 'Ticket', 'reason' => 'Original Reason', 'body' => 'Nota apagada', 'requested_by' => 'Pedido por', 'approval' => 'Nº do pedido',
        'owner' => 'Dono', 'previous_owner' => 'Previous owner', 'new_owner' => 'New owner', 'cancelled' => 'Desmarcado', 'old_name' => 'Previous name', 'new_name' => 'New Name', 'text' => 'Deleted text', 'previous_text' => 'Previous text', 'members' => 'Members', 'leader' => 'Leader', 'days' => 'Period (days)',
    ];

    private static function formatValue(string $key, mixed $value): string
    {
        return match (true) {
            $key === 'worlds' && $value === null => 'All',
            $key === 'role' && is_string($value) => StaffRole::tryFrom($value)?->label() ?? $value,
            in_array($key, ['extra', 'removed'], true) && is_string($value) => StaffPermission::tryFrom($value)?->label() ?? $value,
            $key === 'via' && $value === 'console' => 'Terminal',
            $key === 'status' && is_string($value) && isset(Ticket::STATUSES[$value]) => Ticket::STATUSES[$value],
            $value === null || $value === '' || $value === [] => '—',
            is_bool($value) => $value ? 'Yes' : 'No',
            is_int($value) || is_float($value) => number_format($value, 0, ',', '.'),
            is_array($value) && array_is_list($value) => implode(', ', array_map(fn ($v) => self::formatValue($key, $v), $value)),
            is_array($value) => collect($value)->map(fn ($v, $k) => "{$k}: ".self::formatValue((string) $k, $v))->implode('; '),
            default => (string) $value,
        };
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
