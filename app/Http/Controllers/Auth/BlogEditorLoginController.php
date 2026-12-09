<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Handles dedicated authentication for Blog Editors.
 */
class BlogEditorLoginController
{
    /**
     * Show the Blog Editor login form.
     */
    public function showLoginForm(): View
    {
        return view('auth.blog-editor-login');
    }

    /**
     * Handle a Blog Editor login request.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $this->ensureIsNotRateLimited($request);

        $loginInput = trim($credentials['email']);
        $password = $credentials['password'];
        $remember = $request->boolean('remember');

        $isEmail = filter_var($loginInput, FILTER_VALIDATE_EMAIL);

        $authenticated = Auth::attempt([
            $isEmail ? 'email' : 'username' => $loginInput,
            'password' => $password,
        ], $remember);

        if (! $authenticated) {
            $authenticated = Auth::attempt([
                $isEmail ? 'username' : 'email' => $loginInput,
                'password' => $password,
            ], $remember);
        }

        if (! $authenticated) {
            RateLimiter::hit($this->throttleKey($request));

            throw ValidationException::withMessages([
                'email' => [trans('auth.failed')],
            ]);
        }

        $user = Auth::user();

        if (! $user || $user->role !== UserRole::BlogEditor) {
            Auth::logout();
            RateLimiter::hit($this->throttleKey($request));

            throw ValidationException::withMessages([
                'email' => ['This portal is restricted to authorized Blog Editor accounts.'],
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));
        $request->session()->regenerate();

        return redirect()->intended(route('admin.blogs.index'))
            ->with('success', 'Welcome to the Blog Editorial Portal, ' . $user->name . '!');
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function ensureIsNotRateLimited(Request $request): void
    {
        $throttleKey = $this->throttleKey($request);

        if (! RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($throttleKey);

        throw ValidationException::withMessages([
            'email' => [
                trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ],
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    protected function throttleKey(Request $request): string
    {
        return 'blog-editor:' . Str::transliterate(Str::lower((string) $request->input('email')) . '|' . $request->ip());
    }
}
