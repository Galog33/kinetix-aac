<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

class LanguageController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', Rule::in(SetLocale::LOCALES)]]);
        $request->session()->put('locale', $data['locale']);
        Cookie::queue(Cookie::forever(SetLocale::COOKIE, $data['locale']));
        $previous = url()->previous();
        $base = url('/');

        return $previous === $base || str_starts_with($previous, $base.'/')
            ? redirect()->to($previous)
            : redirect()->route('home');
    }
}
