@extends('layouts.guest')

@section('title', 'Sign In')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/auth/login.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/auth/login.js') }}" defer></script>
@endpush

@section('content')
    <div class="login-shell">
        <header class="login-heading">
            <h1 class="page-title">Sign in to TeamBoard</h1>
            <p class="page-subtitle">Use your company email or unique username (e.g. TB-CM001).</p>
        </header>

        @if (session('info'))
            <div class="login-alert" role="status">{{ session('info') }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="login-form form-stack" novalidate>
            @csrf

            <div class="form-group">
                <label for="email" class="form-label">Email address or Username</label>
                <input id="email"
                       name="email"
                       type="text"
                       class="form-control"
                       value="{{ old('email', old('login', '')) }}"
                       placeholder="name@teamboard.local or TB-CM001"
                       required
                       autocomplete="username"
                       aria-describedby="email-error">
                <p id="email-error" class="form-error login-error" data-validation-error aria-live="polite">
                    @error('email'){{ $message }}@enderror
                </p>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <div class="login-password-field">
                    <input id="password"
                           name="password"
                           type="password"
                           class="form-control"
                           required
                           autocomplete="current-password"
                           aria-describedby="password-error">
                    <button type="button" class="login-password-toggle" data-password-toggle="password" aria-label="Show password" aria-pressed="false">
                        Show
                    </button>
                </div>
                <p id="password-error" class="form-error login-error" data-validation-error aria-live="polite">
                    @error('password'){{ $message }}@enderror
                </p>
            </div>

            <div class="login-options">
                <label class="login-check" for="remember">
                    <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                    <span>Remember me</span>
                </label>
                <a href="{{ route('first-signin.show') }}">First-time sign in?</a>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <p class="login-register-link text-muted">
            First time signing in with an invite code? <a href="{{ route('first-signin.show') }}">Activate account</a>
        </p>
    </div>
@endsection
