@extends('layouts.guest')

@section('title', 'First-Time Sign In')

@section('content')
    <div class="form-stack">
        <div>
            <h1 class="page-title" style="font-size: 20px;">First-Time Sign In</h1>
            <p class="page-subtitle">Enter your username or email, the one-time code from your welcome email, and choose your password.</p>
        </div>

        @if (session('info'))
            <x-alert type="info" :message="session('info')" />
        @endif

        <form method="POST" action="{{ route('first-signin.complete') }}" class="form-stack" novalidate>
            @csrf

            <div class="form-group">
                <label for="login" class="form-label">Username or Email *</label>
                <input id="login" name="login" type="text" class="form-control"
                       value="{{ old('login', $prefillLogin ?? '') }}"
                       placeholder="e.g. TB-CM001 or name@teamboard.local" required>
                @error('login')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="code" class="form-label">One-Time Sign-In Code *</label>
                <input id="code" name="code" type="text" class="form-control"
                       value="{{ old('code') }}"
                       placeholder="8-character code from email"
                       style="letter-spacing: 0.12em; text-transform: uppercase; font-family: monospace;"
                       required>
                @error('code')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="password" class="form-label">New Password (min 8 characters) *</label>
                <input id="password" name="password" type="password" class="form-control" required minlength="8" autocomplete="new-password">
                @error('password')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">Confirm New Password *</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Activate Account &amp; Sign In</button>
        </form>

        <p class="text-muted text-center" style="font-size: 13px;">
            Already have a password? <a href="{{ route('login') }}">Return to Sign In</a>
        </p>
    </div>
@endsection

