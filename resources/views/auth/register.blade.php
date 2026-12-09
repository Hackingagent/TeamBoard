@extends('layouts.guest')

@section('title', 'Register')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/auth/register.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/auth/register.js') }}" defer></script>
@endpush

@section('content')
    @php
        $departmentOptions = $departments ?? [
            ['id' => 1, 'name' => 'Human Resources'],
            ['id' => 2, 'name' => 'Information Technology'],
            ['id' => 3, 'name' => 'Finance'],
            ['id' => 4, 'name' => 'Operations'],
        ];
    @endphp

    <div class="reg-shell">
        <header class="reg-heading">
            <h1 class="page-title">Create employee account</h1>
            <p class="page-subtitle">Join the TeamBoard internal workspace.</p>
        </header>

        <form method="POST" action="{{ route('register') }}" class="reg-form form-stack" novalidate>
            @csrf

            <div class="reg-grid">
                <div class="form-group">
                    <label for="name" class="form-label">Full name</label>
                    <input id="name" name="name" type="text" class="form-control" value="{{ old('name', '') }}" required autocomplete="name">
                    <p id="name-error" class="form-error reg-error" data-validation-error aria-live="polite">@error('name'){{ $message }}@enderror</p>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email address</label>
                    <input id="email" name="email" type="email" class="form-control" value="{{ old('email', '') }}" required autocomplete="email">
                    <p id="email-error" class="form-error reg-error" data-validation-error aria-live="polite">@error('email'){{ $message }}@enderror</p>
                </div>

                <div class="form-group">
                    <label for="department_id" class="form-label">Department</label>
                    <select id="department_id" name="department_id" class="form-control" required>
                        <option value="">Select a department</option>
                        @foreach ($departmentOptions as $department)
                            @php
                                $departmentId = data_get($department, 'id');
                                $departmentName = data_get($department, 'name');
                            @endphp
                            <option value="{{ $departmentId }}" @selected((string) old('department_id') === (string) $departmentId)>{{ $departmentName }}</option>
                        @endforeach
                    </select>
                    <p id="department-error" class="form-error reg-error" data-validation-error aria-live="polite">@error('department_id'){{ $message }}@enderror</p>
                </div>

                <div class="form-group">
                    <label for="job_title" class="form-label">Job title</label>
                    <input id="job_title" name="job_title" type="text" class="form-control" value="{{ old('job_title', '') }}" required autocomplete="organization-title">
                    <p id="job-title-error" class="form-error reg-error" data-validation-error aria-live="polite">@error('job_title'){{ $message }}@enderror</p>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="reg-password-field">
                        <input id="password" name="password" type="password" class="form-control" required autocomplete="new-password">
                        <button type="button" class="reg-password-toggle" data-password-toggle="password" aria-label="Show password" aria-pressed="false">Show</button>
                    </div>
                    <div class="reg-strength" aria-live="polite">
                        <div class="reg-strength-track"><span data-strength-bar></span></div>
                        <span data-strength-label>Password strength</span>
                    </div>
                    <p id="password-error" class="form-error reg-error" data-validation-error aria-live="polite">@error('password'){{ $message }}@enderror</p>
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Confirm password</label>
                    <div class="reg-password-field">
                        <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password">
                        <button type="button" class="reg-password-toggle" data-password-toggle="password_confirmation" aria-label="Show confirmation password" aria-pressed="false">Show</button>
                    </div>
                    <p id="confirmation-error" class="form-error reg-error" data-confirmation-error aria-live="polite">@error('password_confirmation'){{ $message }}@enderror</p>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>

        <p class="reg-login-link text-muted">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
    </div>
@endsection
