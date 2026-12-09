<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $user->load(['departments', 'roles']);

        $activityLogs = $user->activityLogs()
            ->orderByDesc('created_at')
            ->take(15)
            ->get();

        return view('profile.show', [
            'user' => $user,
            'activityLogs' => $activityLogs,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($request->input('form_type') === 'password' || $request->filled('current_password') || $request->filled('password')) {
            $validated = $request->validate([
                'current_password' => ['required', 'string'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            if (! Hash::check($validated['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
            }

            $user->update(['password' => $validated['password']]);

            ActivityLog::record('profile.password_changed', "{$user->name} ({$user->username}) updated their account password.", $user);

            return redirect()->route('profile.show')->with('success', 'Password updated successfully.');
        }

        // Staff are only permitted to update their phone number and bio
        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:40'],
            'bio' => ['nullable', 'string', 'max:500'],
        ]);

        $user->update([
            'phone' => $validated['phone'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ]);

        ActivityLog::record('profile.updated', "{$user->name} ({$user->username}) updated their phone number and bio.", $user);

        return redirect()->route('profile.show')->with('success', 'Profile information updated.');
    }
}
