<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = Auth::user() ?? User::with('departments')->first();

        return view('profile.show', [
            'user' => $user,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user() ?? User::firstOrFail();

        if ($request->filled('current_password') || $request->filled('password')) {
            $validated = $request->validate([
                'current_password' => ['required', 'string'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            if (! Hash::check($validated['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
            }

            $user->update(['password' => $validated['password']]);

            ActivityLog::record('profile.password_changed', "{$user->name} updated their account password.", $user);

            return redirect()->route('profile.show')->with('success', 'Password updated successfully.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'office_location' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:500'],
        ]);

        $user->update($validated);

        ActivityLog::record('profile.updated', "{$user->name} updated their profile details.", $user);

        return redirect()->route('profile.show')->with('success', 'Profile information updated.');
    }
}

