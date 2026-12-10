<?php

namespace App\Http\Controllers;

use App\Actions\SignInModerator;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, SignInModerator $action): RedirectResponse
    {
        $action->execute($request->validated('login'), $request->validated('password'), (string) $request->ip());
        $request->session()->regenerate();

        return to_route('home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
