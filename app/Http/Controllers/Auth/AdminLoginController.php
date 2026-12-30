<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminLoginController extends Controller
{
    public function create()
    {
        return view('admin.auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'admin|'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (! Auth::attempt([
            'email' => Str::lower($credentials['email']),
            'password' => $credentials['password'],
            'role' => User::ROLE_ADMIN,
        ])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        RateLimiter::clear($key);

        $user = Auth::user();
        if (! $user instanceof User) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Unable to complete login.']);
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'Your account has been suspended. Please contact the SkillBridge team.']);
        }

        $request->session()->regenerate();

        $redirectTo = $request->input('redirect_to');
        if (! is_string($redirectTo) || $redirectTo === '') {
            $redirectTo = $request->session()->pull('url.intended');
        }
        if (! is_string($redirectTo) || $redirectTo === '') {
            $redirectTo = route('admin.dashboard');
        }

        return redirect()->to($this->safeAdminRedirectUrl($request, $redirectTo));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'You have been signed out.');
    }

    private function safeAdminRedirectUrl(Request $request, string $redirectTo): string
    {
        $url = filter_var($redirectTo, FILTER_VALIDATE_URL);
        if ($url === false) {
            return route('admin.dashboard');
        }

        $target = parse_url($url);
        $app = parse_url(url('/'));
        if (($target['host'] ?? null) !== ($app['host'] ?? null)
            || ($target['scheme'] ?? null) !== ($app['scheme'] ?? null)
            || ($target['port'] ?? null) !== ($app['port'] ?? null)) {
            return route('admin.dashboard');
        }

        $path = $target['path'] ?? '/';
        if (! str_starts_with($path, '/admin/') && $path !== '/admin') {
            return route('admin.dashboard');
        }

        try {
            app('router')->getRoutes()->match(Request::create($path, 'GET'));
            return $url;
        } catch (\Throwable) {
            return route('admin.dashboard');
        }
    }
}
