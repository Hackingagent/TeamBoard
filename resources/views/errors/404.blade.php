@extends('layouts.guest')

@section('title', '404 — Page Not Found')

@section('content')
    <div class="form-stack text-center">
        <div>
            <x-badge variant="brand">Error 404</x-badge>
            <h1 class="page-title" style="margin-top: 10px;">Page Not Found</h1>
            <p class="page-subtitle">
                The TeamBoard page, document, or notice you requested does not exist or has been removed.
            </p>
        </div>

        <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
            <a href="{{ route('dashboard') }}" class="btn btn-primary">Back to Dashboard</a>
        </div>
    </div>
@endsection

