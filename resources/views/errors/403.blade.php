@extends('layouts.guest')

@section('title', '403 — Access Denied')

@section('content')
    <div class="form-stack text-center">
        <div>
            <x-badge variant="danger">Error 403</x-badge>
            <h1 class="page-title" style="margin-top: 10px;">Access Denied</h1>
            <p class="page-subtitle">
                {{ $exception->getMessage() ?: 'You do not have the required role or permission to access this page or resource.' }}
            </p>
        </div>

        <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
            <a href="{{ route('dashboard') }}" class="btn btn-primary">Back to Dashboard</a>
            <a href="{{ route('login') }}" class="btn btn-secondary">Sign In</a>
        </div>
    </div>
@endsection

