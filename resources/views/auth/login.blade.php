@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
    <div class="form-stack">
        <div>
            <h1 class="page-title" style="font-size: 20px;">Sign in to your account</h1>
            <p class="page-subtitle">Use your company email and password.</p>
        </div>

        {{-- TODO (Frontend Member 1): Complete login form with client-side JS validation & password visibility toggle --}}
        <form method="POST" action="{{ route('login') }}" class="form-stack" novalidate>
            @csrf
            <div class="form-group">
                <label for="email" class="form-label">Email address</label>
                <input id="email" name="email" type="email" class="form-control" required autocomplete="email">
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" type="password" class="form-control" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <p class="text-muted text-center">
            Need an account? <a href="{{ route('register') }}">Register</a>
        </p>
    </div>
@endsection
