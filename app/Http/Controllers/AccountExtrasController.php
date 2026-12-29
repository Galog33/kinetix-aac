<?php

namespace App\Http\Controllers;

use App\Models\AccountDeletion;
use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Support\AccountBadges;
use App\Support\Guilds;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Badges da conta e exclusão da conta. */
class AccountExtrasController extends Controller
{
    public function badges(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        return view('account.badges', [
            'unlocked' => AccountBadges::unlocked($account),
            'hidden' => DB::table('account_badge_hidden')->where('account_id', $account->id)->pluck('badge_id')->map(fn ($v) => (int) $v)->all(),
        ]);
    }

    public function saveBadges(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();
        $unlocked = AccountBadges::unlocked($account);
        $shown = array_map('intval', (array) $request->input('visible', []));

        DB::transaction(function () use ($account, $unlocked, $shown) {
            DB::table('account_badge_hidden')->where('account_id', $account->id)->delete();
            $rows = array_map(fn ($id) => ['account_id' => $account->id, 'badge_id' => $id], array_values(array_diff($unlocked, $shown)));
            if ($rows) {
                DB::table('account_badge_hidden')->insert($rows);
            }
        });

        return redirect()->route('account.manage')->with('status', 'Badges atualizadas.');
    }

    public function terminate(Request $request)
    {
        return view('account.terminate', [
            'scheduled' => AccountDeletion::where('account_id', $request->user()->id)->first(),
            'days' => (int) config('ot.account_deletion_days'),
            'characters' => DB::connection('canary')->table('players')->where('account_id', $request->user()->id)->where('deletion', 0)->orderBy('name')->get(['name', 'level']),
        ]);
    }

    public function requestTermination(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();
        $request->validate(
            ['password' => ['required', 'string'], 'confirm' => ['accepted']],
            ['password.required' => 'Enter the account password.', 'confirm.accepted' => 'Mark the confirmation to continue.']
        );
        if (! $account->checkPassword($request->input('password'))) {
            return back()->withErrors(['password' => 'Incorrect password.']);
        }
        if (AccountDeletion::where('account_id', $account->id)->exists()) {
            return back()->withErrors(['password' => 'The deletion of this account has already been requested.']);
        }
        $playerIds = DB::connection('canary')->table('players')->where('account_id', $account->id)->pluck('id');
        if (DB::connection('canary')->table('character_auctions')->whereIn('player_id', $playerIds)->whereIn('status', [0, 1, 2])->exists()) {
            return back()->withErrors(['password' => 'There are characters in this auction account at Char Bazaar.']);
        }
        if (DB::connection('canary')->table('character_auctions')->where('bidder_account_id', $account->id)->whereIn('status', [1, 2])->exists()) {
            return back()->withErrors(['password' => 'This account is winning an auction at Char Bazaar. Wait for the auction to end.']);
        }
        if ($guild = Guilds::ledBy($playerIds)) {
            return back()->withErrors(['password' => "A character in this account is the leader of the guild {$guild} . Pass the lead or dissolve the guild before deleting the account."]);
        }

        $deleteAt = now()->addDays(max(1, (int) config('ot.account_deletion_days')));
        AccountDeletion::create(['account_id' => $account->id, 'delete_at' => $deleteAt, 'ip' => $request->ip()]);
        AccountEvent::record($account->id, 'deletion_request', 'Marcada para '.$deleteAt->format('d/m/Y H:i').'.');

        return redirect()->route('account.terminate')->with('status', 'Deleting the scheduled account. You can cancel until the scheduled date.');
    }

    public function cancelTermination(Request $request)
    {
        if (AccountDeletion::where('account_id', $request->user()->id)->delete()) {
            AccountEvent::record($request->user()->id, 'deletion_cancel');
        }

        return redirect()->route('account.manage')->with('status', 'The account deletion has been cancelled.');
    }
}
