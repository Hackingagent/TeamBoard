@extends('layouts.guest')

@section('title', 'First-Time Sign In')

@section('content')
    <div class="form-stack">
        @if (empty($verifiedUser))
            {{-- STEP 1: Verify Username/Email & One-Time Code --}}
            <div>
                <x-badge variant="brand">Step 1 of 2</x-badge>
                <h1 class="page-title" style="font-size: 20px; margin-top: 8px;">Verify Your Account</h1>
                <p class="page-subtitle">Enter your username or email and the one-time sign-in code sent to you.</p>
            </div>

            @if (session('info'))
                <x-alert type="info" :message="session('info')" />
            @endif

            <form method="POST" action="{{ route('first-signin.verify') }}" class="form-stack" novalidate>
                @csrf

                <div class="form-group">
                    <label for="login" class="form-label">Username or Email *</label>
                    <input id="login" name="login" type="text" class="form-control"
                           value="{{ old('login', $prefillLogin ?? '') }}"
                           placeholder="e.g. TB-NT001 or name@teamboard.local"
                           autocomplete="username"
                           required>
                    @error('login')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="code" class="form-label">One-Time Sign-In Code *</label>
                    <input id="code" name="code" type="text" class="form-control"
                           value="{{ old('code') }}"
                           placeholder="Enter 8-character code"
                           style="letter-spacing: 0.14em; text-transform: uppercase; font-family: monospace;"
                           required>
                    @error('code')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary btn-block">Verify Code &amp; Continue</button>
            </form>
        @else
            {{-- STEP 2: Code Confirmed — Create Personal Password --}}
            <div>
                <x-badge variant="success">Step 2 of 2 &bull; Code Verified</x-badge>
                <h1 class="page-title" style="font-size: 20px; margin-top: 8px;">Create Your Password</h1>
                <p class="page-subtitle">
                    Verified account: <strong>{{ $verifiedUser->name }}</strong>
                    (<code style="font-size: 12px;">{{ $verifiedUser->username }}</code>)
                </p>
            </div>

            @if (session('success'))
                <x-alert type="success" :message="session('success')" />
            @endif

            <form method="POST" action="{{ route('first-signin.complete') }}" class="form-stack" novalidate>
                @csrf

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

                <button type="submit" class="btn btn-primary btn-block">Set Password &amp; Sign In</button>
            </form>

            <form method="POST" action="{{ route('first-signin.reset') }}" class="text-center">
                @csrf
                <button type="submit" style="background:none; border:none; color:var(--text-muted); font-size:12.5px; cursor:pointer; text-decoration:underline;">
                    Use a different account
                </button>
            </form>
        @endif

        <p class="text-muted text-center" style="font-size: 13px;">
            Already set your password? <a href="{{ route('login') }}">Return to Sign In</a>
        </p>
    </div>
@endsection
