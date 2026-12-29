<?php

namespace App\Support;

use App\Models\AccountDeletion;
use App\Models\Canary\Account;
use App\Models\CharacterDeletion;
use App\Models\StaffAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Throwable;

/**
 * Ações de suporte que a equipe faz pela ficha da conta (pedidos comuns de jogador). Cada uma exige um motivo,
 * vai para o log de auditoria e, quando mexe no acesso, avisa o jogador por e-mail.
 *
 * As que mexem no personagem só rodam com ele fora do jogo: o Canary regrava nome e posição ao salvar.
 */
class SupportActions
{
    /** Derruba todas as sessões: o login do jogo (account_sessions) e o login no site. */
    public static function endSessions(Account $account, string $note, Account $staff): int
    {
        $count = DB::connection('canary')->table('account_sessions')->where('account_id', $account->id)->delete()
            + DB::table(config('session.table', 'sessions'))->where('user_id', $account->id)->delete();
        self::audit('account.sessions_end', $account, $note, ['sessions' => $count], $staff);

        return $count;
    }

    /** Envia ao e-mail da conta o link para criar uma senha nova e derruba as sessões abertas. */
    public static function sendPasswordReset(Account $account, string $note, Account $staff): ?string
    {
        if (! $account->email) {
            return 'The account has no e-mail registered.';
        }
        $status = Password::sendResetLink(['email' => $account->email]);
        if ($status === Password::RESET_THROTTLED) {
            return 'A password exchange link has just been sent to this account. Wait a minute to send another.';
        }
        if ($status !== Password::RESET_LINK_SENT) {
            return 'Could not send password exchange link.';
        }

        DB::connection('canary')->table('account_sessions')->where('account_id', $account->id)->delete();
        DB::table(config('session.table', 'sessions'))->where('user_id', $account->id)->delete();
        self::audit('account.password_reset', $account, $note, [], $staff);

        return null;
    }

    public static function disableTwoFactor(Account $account, string $note, Account $staff): ?string
    {
        if (! $method = TwoFactor::method($account->id)) {
            return 'Two-step verification is already off in this account.';
        }

        TwoFactor::disable($account->id);
        self::audit('account.2fa_disable', $account, $note, ['method' => $method], $staff);
        self::mail($account->email, 'Two-step verification off',
            "A pedido seu, a equipe desligou a verificação em duas etapas da conta {$account->name}.\n\n"
            .'Activate again as soon as you can, in Manage Account: '.route('account.manage')."\n\n"
            .'If you didn\'t ask for this, change the password now and talk to the staff over the website.');

        return null;
    }

    /** Troca o e-mail da conta e avisa os dois endereços (o antigo fica sabendo, caso não tenha pedido). */
    public static function changeEmail(Account $account, string $email, string $note, Account $staff): void
    {
        $old = (string) $account->email;
        $account->email = $email;
        $account->save();

        self::audit('account.email_change', $account, $note, ['from' => $old, 'to' => $email], $staff);
        $text = "A equipe trocou o e-mail da conta {$account->name} para {$email}.\n\n"
            .'If you didn\'t ask for this, answer the staff for the site as soon as possible.';
        self::mail($old, 'Changed account email', $text);
        self::mail($email, 'Changed account email', $text);
    }

    public static function cancelAccountDeletion(Account $account, string $note, Account $staff): bool
    {
        $deleted = AccountDeletion::where('account_id', $account->id)->delete();
        if ($deleted) {
            self::audit('account.deletion_cancel', $account, $note, [], $staff);
        }

        return (bool) $deleted;
    }

    /** Troca o nome do personagem (sai também o bloqueio de nome, se houver). */
    public static function rename(Account $account, object $player, string $name, string $note, Account $staff): ?string
    {
        $db = DB::connection('canary');
        if ($error = self::offlineError($player)) {
            return $error;
        }
        if ($db->table('character_auctions')->where('player_id', $player->id)->whereIn('status', [1, 2])->exists()) {
            return 'This character is in Char Bazaar. Wait until the auction is over to change the name.';
        }
        if ($error = CharacterCreator::nameErrorPt($name)) {
            return $error;
        }

        $db->table('players')->where('id', $player->id)->update(['name' => $name]);
        $db->table('player_namelocks')->where('player_id', $player->id)->delete();
        self::audit('players.rename', $account, $note, ['from' => $player->name, 'to' => $name], $staff);

        return null;
    }

    /** Leva o personagem para o templo da cidade escolhida (personagem preso). */
    public static function moveToTemple(Account $account, object $player, int $townId, string $note, Account $staff): ?string
    {
        if ($error = self::offlineError($player)) {
            return $error;
        }
        $town = DB::connection('canary')->table('towns')->where('id', $townId)->first();
        if (! $town || ! $town->posx) {
            return 'City not found.';
        }

        DB::connection('canary')->table('players')->where('id', $player->id)
            ->update(['posx' => $town->posx, 'posy' => $town->posy, 'posz' => $town->posz]);
        self::audit('players.temple', $account, $note, ['character' => $player->name, 'town' => $town->name], $staff);

        return null;
    }

    public static function cancelCharacterDeletion(Account $account, object $player, string $note, Account $staff): bool
    {
        $deleted = CharacterDeletion::where('player_id', $player->id)->delete();
        if ($deleted) {
            self::audit('players.deletion_cancel', $account, $note, ['character' => $player->name], $staff);
        }

        return (bool) $deleted;
    }

    private static function offlineError(object $player): ?string
    {
        return DB::connection('canary')->table('players_online')->where('player_id', $player->id)->exists()
            ? "{$player->name} está dentro do jogo. Peça para sair (ou espere sair) e tente de novo."
            : null;
    }

    /** @param  array<string, mixed>  $data */
    private static function audit(string $action, Account $account, string $note, array $data, Account $staff): void
    {
        StaffAuditLog::record($action, ['type' => 'account', 'id' => $account->id, 'label' => $account->name], $note, $data, Worlds::default(), $staff);
    }

    private static function mail(?string $to, string $subject, string $text): void
    {
        if (! $to) {
            return;
        }
        try {
            Mail::raw($text, fn ($m) => $m->to($to)->subject(config('app.name')." - {$subject}"));
        } catch (Throwable $e) {
            Log::warning("Falha ao enviar aviso de suporte para {$to}: {$e->getMessage()}");
        }
    }
}
