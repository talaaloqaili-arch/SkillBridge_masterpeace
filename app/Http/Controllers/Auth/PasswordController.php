<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function request(): View
    {
        return view('auth.passwords.email');
    }

    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        Password::sendResetLink(['email' => Str::lower($data['email'])]);

        return back()->with('status', 'If an account matches that email address, reset instructions will be sent.');
    }

    public function reset(Request $request, string $token): View
    {
        return view('auth.passwords.reset', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $loginRoute = 'login';
        $status = Password::reset(
            $data,
            function (User $user, string $password) use (&$loginRoute): void {
                $user->forceFill(['password' => $password])->save();
                event(new PasswordReset($user));
                $loginRoute = $user->isAdmin() ? 'admin.login' : 'login';
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route($loginRoute)
                ->with('success', 'Your password has been reset. You can now sign in.');
        }

        $message = $status === Password::INVALID_TOKEN
            ? 'This password reset link is invalid or has expired. Request a new one.'
            : 'Unable to reset the password for this account. Request a new reset link.';

        return back()->withInput($request->only('email'))->withErrors(['email' => $message]);
    }
}
