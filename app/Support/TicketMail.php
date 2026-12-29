<?php

namespace App\Support;

use App\Models\Canary\Account;
use App\Models\Ticket;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * E-mails do suporte em texto simples (como o código da 2FA). Vão para o e-mail da conta ou, num pedido de
 * recuperação sem login, para o contato informado, com o link secreto do ticket.
 */
class TicketMail
{
    /** A equipe respondeu: avisa o jogador com o link do ticket e, se for o caso, o prazo do fechamento automático. */
    public static function replied(Ticket $ticket): void
    {
        $closing = $ticket->autoClosesAt();
        $text = "Staff replied to ticket #{$ticket->id} ({$ticket->subject}).\n\n"
            .($ticket->isClosed()
                ? "The ticket was closed. Tell us how the service was: the evaluation is at the end of the conversation. \n \n"
                : 'Read the answer and continue the conversation through the site'.($closing ? ". Without a reply, the ticket will close automatically in {$closing->locale('en')->diffForHumans(syntax: true)}" : '').".\n\n")
            .$ticket->playerUrl();

        self::send($ticket, "Reply to ticket #{$ticket->id}", $text);
    }

    /** O ticket fechou sozinho por falta de resposta do jogador. */
    public static function autoClosed(Ticket $ticket, int $days): void
    {
        self::send($ticket, "Ticket #{$ticket->id} fechado",
            "Your ticket #{$ticket->id} ({$ticket->subject}) was closed after {$days} days without a reply.\n\n"
            ."If you still need help open a new ticket. \n \n".$ticket->playerUrl());
    }

    /** Pedido de recuperação aberto: o visitante recebe o link para acompanhar. */
    public static function recoveryOpened(Ticket $ticket): void
    {
        self::send($ticket, "Account recovery request #{$ticket->id}",
            "We received your account recovery request (#{$ticket->id}). Staff will review the information and respond through this link:\n\n"
            .$ticket->playerUrl()."\n \n Do not share this link: whoever has the link sees and answers the request.");
    }

    /**
     * Aviso ao e-mail atual da conta de que alguém pediu para recuperá-la (sem dizer o contato informado).
     * Se o dono não pediu, ele fica sabendo e pode proteger a conta.
     */
    public static function recoveryAlert(Ticket $ticket, string $ownerEmail): void
    {
        if (strcasecmp($ownerEmail, (string) $ticket->guest_email) === 0) {
            return;
        }

        self::deliver($ticket, $ownerEmail, 'Request for recovery from your account',
            "Someone opened a request to recover access to your account (#{$ticket->id}). Staff will only restore access after verifying ownership.\n\n"
            ."If it was you, wait for the reply in the email that was informed in the order. If not, change your password, activate two-step verification and generate a Recovery Key: \n \n"
            .route('account.manage'));
    }

    /** Envia para o contato do ticket (e-mail da conta ou do visitante). */
    private static function send(Ticket $ticket, string $subject, string $text): void
    {
        $email = $ticket->guest_email ?? Account::whereKey($ticket->account_id)->value('email');
        if ($email) {
            self::deliver($ticket, $email, $subject, $text);
        }
    }

    /** Sem derrubar a ação da equipe se o servidor de e-mail falhar (o ticket já está salvo no site). */
    private static function deliver(Ticket $ticket, string $email, string $subject, string $text): void
    {
        $server = config('app.name');
        try {
            Mail::raw($text."\n \n This is an automatic warning. Answer by site, not by email.", function ($m) use ($email, $server, $subject) {
                $m->to($email)->subject("{$server} - {$subject}");
            });
        } catch (Throwable $e) {
            Log::warning("Falha ao enviar e-mail do ticket #{$ticket->id}: {$e->getMessage()}");
        }
    }
}
