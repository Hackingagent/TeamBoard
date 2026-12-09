<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Sign In') — {{ config('app.name', 'TeamBoard') }}</title>

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body class="guest-body">
    <header class="guest-header">
        <a href="{{ route('dashboard') }}" class="brand-link">
            <span class="brand-mark">TB</span>
            <span class="brand-title">TeamBoard</span>
        </a>
        <p class="guest-tagline">Internal Employee Portal &amp; Announcement System</p>
    </header>

    <main class="guest-card">
        @yield('content')
    </main>

    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
