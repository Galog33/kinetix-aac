<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\Canary\Account;
use App\Models\StaffMember;
use App\Support\SupportActions;
use App\Support\Worlds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Ações de suporte da ficha da conta (aba Suporte). Exigem players.support no mundo principal e um motivo,
 * que vai para o log de auditoria. Contas da equipe ficam de fora: mexer nelas é com quem gerencia a equipe.
 */
class SupportActionController extends Controller
{
    public function endSessions(Request $request, Account $account): RedirectResponse
    {
        $note = $this->authorizeAndNote($request, $account);
        $count = SupportActions::endSessions($account, $note, $request->user());

        return $this->done($account, $count ? "{$count} session(s) terminated. The player needs to enter again." : 'The account didn\'t have any open sessions.');
    }

    public function passwordReset(Request $request, Account $account): RedirectResponse
    {
        $note = $this->authorizeAndNote($request, $account);

        return $this->done($account, SupportActions::sendPasswordReset($account, $note, $request->user())
            ?? 'Password exchange link sent to the account email. Open sessions are closed.');
    }

    public function disableTwoFactor(Request $request, Account $account): RedirectResponse
    {
        $note = $this->authorizeAndNote($request, $account);

        return $this->done($account, SupportActions::disableTwoFactor($account, $note, $request->user())
            ?? 'Two-step check off. The player was warned by email.');
    }

    public function changeEmail(Request $request, Account $account): RedirectResponse
    {
        $note = $this->authorizeAndNote($request, $account);
        $email = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('canary.accounts', 'email')->ignore($account->id)],
        ], ['email.unique' => 'This email is already in use on another account.'], ['email' => 'new email'])['email'];

        SupportActions::changeEmail($account, $email, $note, $request->user());

        return $this->done($account, 'The old address and the new one were notified.');
    }

    public function cancelAccountDeletion(Request $request, Account $account): RedirectResponse
    {
        $note = $this->authorizeAndNote($request, $account);

        return $this->done($account, SupportActions::cancelAccountDeletion($account, $note, $request->user())
            ? 'Delete from cancelled account.' : 'The account didn\'t have an exclusion marked.');
    }

    public function rename(Request $request, Account $account, int $player): RedirectResponse
    {
        $note = $this->authorizeAndNote($request, $account);
        $name = trim((string) $request->validate(['name' => ['required', 'string', 'max:30']], [], ['name' => 'new name'])['name']);
        $character = $this->character($account, $player);

        $error = SupportActions::rename($account, $character, $name, $note, $request->user());

        return $error ? back()->withInput()->withErrors(['name' => $error]) : $this->done($account, "{$character->name} agora se chama {$name}.");
    }

    public function temple(Request $request, Account $account, int $player): RedirectResponse
    {
        $note = $this->authorizeAndNote($request, $account);
        $town = (int) $request->validate(['town_id' => ['required', 'integer']], [], ['town_id' => 'cidade'])['town_id'];
        $character = $this->character($account, $player);

        return $this->done($account, SupportActions::moveToTemple($account, $character, $town, $note, $request->user())
            ?? "{$character->name} will appear at the temple on the next login.");
    }

    public function cancelCharacterDeletion(Request $request, Account $account, int $player): RedirectResponse
    {
        $note = $this->authorizeAndNote($request, $account);
        $character = $this->character($account, $player);

        return $this->done($account, SupportActions::cancelCharacterDeletion($account, $character, $note, $request->user())
            ? "Deletion of {$character->name} canceled." : "{$character->name} had no scheduled deletion.");
    }

    /** Confere a permissão, recusa contas da equipe e devolve o motivo validado. */
    private function authorizeAndNote(Request $request, Account $account): string
    {
        Gate::authorize(StaffPermission::PlayersSupport->value, Worlds::default());
        abort_if(StaffMember::where('account_id', $account->id)->exists(), 403, 'Staff accounts can\'t be altered around here.');

        return $request->validate(['support_reason' => ['required', 'string', 'min:3', 'max:255']])['support_reason'];
    }

    private function character(Account $account, int $player): object
    {
        $character = DB::connection('canary')->table('players')->where('id', $player)->where('account_id', $account->id)
            ->where('deletion', 0)->first(['id', 'name', 'account_id', 'town_id']);
        abort_unless($character, 404);

        return $character;
    }

    private function done(Account $account, string $message): RedirectResponse
    {
        return redirect()->route('admin.players.show', ['account' => $account->id, 'tab' => 'support'])->with('status', $message);
    }
}
