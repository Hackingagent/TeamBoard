<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate using either Email OR unique Username (e.g. TB-CM001).
     */
    public function login(Request $request): RedirectResponse
    {
        $identifier = trim((string) ($request->input('login') ?? $request->input('email', '')));
        $request->merge(['login' => $identifier]);

        $validated = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $field = filter_var($validated['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($field, $validated['login'])->first();

        if ($user && $user->must_set_password) {
            return redirect()
                ->route('first-signin.show', ['login' => $user->username])
                ->with('info', 'Please complete your first sign-in using the one-time code sent to your email.');
        }

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            ActivityLog::record(
                'auth.login_failed',
                "Failed login attempt for identifier \"{$validated['login']}\".",
                $user,
                ['identifier' => $validated['login']],
                $user?->id
            );

            return back()
                ->withErrors(['email' => 'Invalid email/username or password.', 'login' => 'Invalid email/username or password.'])
                ->withInput($request->only('login', 'email', 'remember'));
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        ActivityLog::record(
            'auth.login',
            "{$user->name} ({$user->username}) signed in via {$field}.",
            $user
        );

        return redirect()->intended(route('dashboard'))
            ->with('success', "Welcome back, {$user->name}!");
    }

    public function showFirstSignIn(Request $request): View
    {
        return view('auth.first-signin', [
            'prefillLogin' => (string) $request->query('login', ''),
        ]);
    }

    /**
     * Verify one-time invite code sent by email and let the staff member set their own password.
     */
    public function completeFirstSignIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string'],
            'code' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $identifier = trim($validated['login']);
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($field, $identifier)->first();

        if (! $user || ! $user->must_set_password || ! $user->invite_code_hash) {
            return back()
                ->withErrors(['login' => 'No pending first-time sign-in found for this account.'])
                ->withInput($request->only('login'));
        }

        if ($user->invite_code_expires_at && $user->invite_code_expires_at->isPast()) {
            return back()
                ->withErrors(['code' => 'This sign-in code has expired. Please ask an administrator to resend an invite.'])
                ->withInput($request->only('login'));
        }

        $normalizedCode = strtoupper(trim($validated['code']));
        if (! Hash::check($normalizedCode, $user->invite_code_hash)) {
            ActivityLog::record(
                'auth.first_signin_failed',
                "Invalid first sign-in code attempted for {$user->username}.",
                $user,
                [],
                $user->id
            );

            return back()
                ->withErrors(['code' => 'The sign-in code is invalid. Please check your welcome email.'])
                ->withInput($request->only('login'));
        }

        $user->update([
            'password' => $validated['password'],
            'invite_code_hash' => null,
            'invite_code_expires_at' => null,
            'must_set_password' => false,
            'email_verified_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        ActivityLog::record(
            'auth.first_signin_completed',
            "{$user->name} ({$user->username}) completed first-time sign-in and set their password.",
            $user
        );

        return redirect()->route('dashboard')
            ->with('success', "Welcome to TeamBoard, {$user->name}! Your password has been set.");
    }

    public function showRegister(): View
    {
        return view('auth.register', [
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'job_title' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $username = User::generateUniqueUsername($validated['name']);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $username,
            'email' => $validated['email'],
            'job_title' => $validated['job_title'],
            'password' => $validated['password'],
            'must_set_password' => false,
            'email_verified_at' => now(),
        ]);

        $user->syncRoleSlugs(['employee']);
        $user->departments()->attach($validated['department_id']);

        Auth::login($user);
        $request->session()->regenerate();

        ActivityLog::record(
            'auth.registered',
            "{$user->name} registered a new account ({$user->username}).",
            $user
        );

        return redirect()->route('dashboard')
            ->with('success', "Account created! Your unique username is {$user->username}.");
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            ActivityLog::record(
                'auth.logout',
                "{$user->name} ({$user->username}) signed out.",
                $user
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'You have been signed out.');
    }
}

