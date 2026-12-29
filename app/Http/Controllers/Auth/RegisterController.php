<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccountEvent;
use App\Models\Canary\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function show()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9]+$/',
                Rule::unique('canary.accounts', 'name'),
            ],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('canary.accounts', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
            'terms' => ['accepted'],
        ], [
            'name.regex' => 'Use only letters and numbers in the account name.',
            'name.unique' => 'This account name is already in use.',
            'email.unique' => 'This e-mail is already registered.',
            'terms.accepted' => 'You need to accept the terms.',
        ]);

        $account = Account::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Account::hashPassword($data['password']),
            'creation' => time(),
        ]);

        AccountEvent::record($account->id, 'register', 'By the website.');
        Auth::login($account);
        $request->session()->regenerate();

        return redirect('/account');
    }
}
