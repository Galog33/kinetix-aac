<?php

namespace App\Http\Middleware;

use App\Support\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** O painel da equipe só abre para contas com verificação em duas etapas ligada (ot.admin.require_two_factor). */
class EnsureStaffTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('ot.admin.require_two_factor') && TwoFactor::method((int) $request->user()->id) === null) {
            return redirect()->route('account.manage')
                ->with('status', 'To enter the staff panel, enable two-step verification of your account.');
        }

        return $next($request);
    }
}
