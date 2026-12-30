<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Account Settings: e-mail, password and account deletion. */
class AccountController extends Controller
{
    public function edit()
    {
        return view('dashboard.settings');
    }

    public function updateEmail(Request $request)
    {
        $data = $request->validateWithBag('email', [
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($request->user()->id)],
            'current_password' => ['required', 'current_password'],
        ]);
        $request->user()->update(['email' => strtolower($data['email'])]);

        return back()->with('success', 'E-mail address updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ]);
        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Password changed.');
    }

    public function destroy(Request $request)
    {
        $request->validateWithBag('delete', ['delete_password' => ['required', 'current_password']]);
        $user = $request->user();
        abort_if($user->isAdmin(), 403, 'Administrator accounts cannot be self-deleted.');
        if ($user->hasPaymentHistory()) {
            return back()->with('error', 'Your account has payment history and cannot be deleted. Contact support if you need help with your account.');
        }

        Auth::logout();
        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
        }
        $user->delete(); // cascades to skills, listings, exchanges, messages, reviews…
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Your account has been deleted.');
    }
}
