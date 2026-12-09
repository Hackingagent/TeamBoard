@extends('layouts.guest')

@section('title', 'Register')

@section('content')
    <div class="form-stack">
        <div>
            <h1 class="page-title" style="font-size: 20px;">Create employee account</h1>
            <p class="page-subtitle">Join the TeamBoard internal workspace.</p>
        </div>

        {{-- TODO (Frontend Member 1): Build registration form (name, email, department, job title, password, confirm password) + JS validation --}}
        <div class="alert alert-info">
            <span>Assigned to <strong>Frontend Member 1</strong> — Build the registration form here.</span>
        </div>

        <p class="text-muted text-center">
            Already registered? <a href="{{ route('login') }}">Sign in</a>
        </p>
    </div>
@endsection
