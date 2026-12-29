<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Algo que o próprio jogador fez no acesso da conta (login, troca de senha, 2FA...), com IP e navegador.
 * Aparece no Histórico da ficha da conta. O que a equipe faz fica no StaffAuditLog.
 */
class AccountEvent extends Model
{
    public const UPDATED_AT = null;

    /** Código => [texto, ícone, cor, grupo do histórico (AccountTimeline::GROUPS)]. */
    public const TYPES = [
        'login' => ['Entrou no site', 'log-in', 'neutral', 'access'],
        'game_login' => ['Joined the game client', 'gamepad-2', 'neutral', 'access'],
        'login_failed' => ['Attempted login refused', 'lock', 'warning', 'access'],
        'code_failed' => ['Right password, but check code in two steps wrong', 'shield-alert', 'warning', 'access'],
        'sessions_end' => ['Closed other sessions', 'log-out', 'neutral', 'access'],
        'register' => ['Account created', 'user-plus', 'success', 'security'],
        'password_change' => ['You changed the password.', 'key-round', 'info', 'security'],
        'password_reset' => ['You created a new password via the email link', 'key-round', 'warning', 'security'],
        'recovery_key' => ['Changed password with Recovery Key', 'key-round', 'warning', 'security'],
        'email_change' => ['Trocou o e-mail', 'mail', 'warning', 'security'],
        'two_factor_on' => ['Enabled two-step verification', 'shield-check', 'success', 'security'],
        'two_factor_off' => ['Disabled two-step verification', 'shield-off', 'warning', 'security'],
        'temp_password' => ['Generate a temporary password', 'timer', 'info', 'security'],
        'temp_password_off' => ['Could not close temporary folder: %s', 'timer-off', 'neutral', 'security'],
        'connection_add' => ['Linked an external account', 'link', 'info', 'security'],
        'connection_remove' => ['Unbound an external account', 'unlink', 'neutral', 'security'],
        'deletion_request' => ['He asked to delete the account', 'trash-2', 'danger', 'security'],
        'deletion_cancel' => ['Canceled deletion of account', 'undo-2', 'success', 'security'],
        'character_create' => ['He created a character.', 'user-plus', 'success', 'characters'],
        'character_delete' => ['He asked for the exclusion of a character', 'user-x', 'danger', 'characters'],
        'character_delete_cancel' => ['Canceled exclusion of a character', 'undo-2', 'success', 'characters'],
    ];

    /** Acessos: muitos registros, guardados só pelo prazo de ot.account_events.days. */
    private const ACCESS = ['login', 'game_login', 'login_failed', 'code_failed', 'sessions_end'];

    /** Logins aceitos e recusados, para as regras de App\Support\LoginDetector. */
    public const SUCCESSFUL = ['login', 'game_login'];

    public const FAILED = ['login_failed', 'code_failed'];

    /** A mesma tentativa recusada (conta, IP e motivo) só conta uma vez neste intervalo, em minutos. */
    private const FAILED_INTERVAL = 10;

    protected $guarded = [];

    /** Registra o evento com o IP e o navegador do pedido atual. Uma falha aqui nunca impede a ação do jogador. */
    public static function record(int $accountId, string $type, ?string $detail = null): void
    {
        rescue(function () use ($accountId, $type, $detail) {
            $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
            if (in_array($type, self::FAILED, true) && ! Cache::add('account-event:failed:'.sha1("{$type}|{$accountId}|{$request?->ip()}|{$detail}"), true, now()->addMinutes(self::FAILED_INTERVAL))) {
                return;
            }

            self::create([
                'account_id' => $accountId,
                'type' => $type,
                'detail' => $detail === null ? null : mb_substr($detail, 0, 600),
                'ip' => $request?->ip(),
                'country' => $request ? self::countryOf($request) : null,
                'user_agent' => $request?->userAgent() ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            ]);
        });
    }

    /** País (2 letras) informado pelo proxy na frente do site, como o CF-IPCountry do Cloudflare. */
    private static function countryOf(Request $request): ?string
    {
        $header = (string) config('ot.account_events.country_header');
        $code = $header === '' ? '' : strtoupper((string) $request->header($header));

        return preg_match('/^[A-Z][A-Z0-9]$/', $code) && $code !== 'XX' ? $code : null;
    }

    public function scopeSuccessful(Builder $query): void
    {
        $query->whereIn('type', self::SUCCESSFUL);
    }

    /** @return list<string> tipos de um grupo do histórico */
    public static function typesOf(string $group): array
    {
        return array_keys(array_filter(self::TYPES, fn (array $type) => $type[3] === $group));
    }

    /** Apaga os acessos antigos e tira IP e navegador dos outros eventos antigos. Devolve quantos acessos saíram. */
    public static function prune(int $days): int
    {
        $limit = now()->subDays($days);
        self::where('created_at', '<', $limit)->whereNotIn('type', self::ACCESS)
            ->where(fn ($q) => $q->whereNotNull('ip')->orWhereNotNull('user_agent'))->update(['ip' => null, 'country' => null, 'user_agent' => null]);

        return self::where('created_at', '<', $limit)->whereIn('type', self::ACCESS)->delete();
    }
}
