<?php

namespace App\Http\Controllers;

use App\Models\AccountConnection;
use App\Models\TwitchPartnerApplication;
use Illuminate\Http\Request;

class TwitchController extends Controller
{
    public function index(Request $request)
    {
        $id = $request->user()->id;

        return view('account.twitch', [
            'connection' => AccountConnection::where('account_id', $id)->where('provider', 'twitch')->first(),
            'configured' => AccountConnection::configured('twitch'),
            'application' => TwitchPartnerApplication::where('account_id', $id)->first(),
            'open' => (bool) config('ot.twitch.partner_enrollment_open'),
        ]);
    }

    public function apply(Request $request)
    {
        $id = $request->user()->id;
        abort_unless(config('ot.twitch.partner_enrollment_open'), 403);
        $connection = AccountConnection::where('account_id', $id)->where('provider', 'twitch')->first();
        if (! $connection) {
            return back()->withErrors(['twitch' => 'Link your Twitch account before signing up.']);
        }
        $existing = TwitchPartnerApplication::where('account_id', $id)->first();
        if ($existing && $existing->status !== 'rejected') {
            return back()->withErrors(['twitch' => 'Your channel is already registered.']);
        }

        TwitchPartnerApplication::updateOrCreate(['account_id' => $id], [
            'channel' => $connection->provider_name ?: $connection->provider_id, 'status' => 'pending', 'note' => null,
        ]);

        return back()->with('status', 'Enrollment sent! Staff will analyze your channel.');
    }
}
