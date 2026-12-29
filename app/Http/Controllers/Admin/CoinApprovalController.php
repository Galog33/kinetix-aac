<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\CoinApproval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Aprovações de coins: ajustes grandes esperando uma segunda pessoa da equipe.
 * Ver exige payments.view (rota); aprovar e recusar, coins.manage e não ser quem pediu; cancelar, ser quem pediu.
 */
class CoinApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $pending = CoinApproval::with('requester')->pending()->oldest('id')->get();

        return view('admin.coins.approvals', [
            'pending' => $pending,
            'history' => CoinApproval::with(['requester', 'decider'])->where('status', '!=', 'pending')->latest('decided_at')->paginate(20),
            'threshold' => CoinApproval::threshold(),
            'canDecide' => $request->user()->can(StaffPermission::CoinsManage->value),
            'approverCounts' => $pending->mapWithKeys(fn (CoinApproval $a) => [$a->id => $a->approvers()->count()]),
        ]);
    }

    public function approve(Request $request, CoinApproval $approval): RedirectResponse
    {
        $this->ensureCanDecide($request, $approval);

        if (! $approval->approve($request->user())) {
            return back()->withErrors(['approval' => 'This request has already been decided by someone else.']);
        }

        $what = number_format(abs($approval->amount), 0, ',', '.').' coins';

        return back()->with('status', ($approval->amount > 0 ? "{$what} granted to" : "{$what} removed from")." {$approval->account_name}. Request approved.");
    }

    public function reject(Request $request, CoinApproval $approval): RedirectResponse
    {
        $this->ensureCanDecide($request, $approval);
        $note = $request->validate(['note' => ['nullable', 'string', 'max:200']])['note'] ?? null;

        return $approval->close($request->user(), 'rejected', $note)
            ? back()->with('status', "Coin request for {$approval->account_name} denied. The account was unchanged.")
            : back()->withErrors(['approval' => 'This request has already been decided by someone else.']);
    }

    public function cancel(Request $request, CoinApproval $approval): RedirectResponse
    {
        abort_unless($approval->requested_by === $request->user()->id, 403);

        return $approval->close($request->user(), 'cancelled')
            ? back()->with('status', 'Order cancelled, nothing changed in the account.')
            : back()->withErrors(['approval' => 'This request has already been decided.']);
    }

    private function ensureCanDecide(Request $request, CoinApproval $approval): void
    {
        abort_unless($request->user()->can(StaffPermission::CoinsManage->value), 403);
        abort_if($approval->requested_by === $request->user()->id, 403, 'Those who requested the adjustment cannot approve or refuse their own request.');
    }
}
