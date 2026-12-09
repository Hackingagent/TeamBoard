<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="TeamBoard — Internal Employee Directory, Announcements & Document Sharing Intranet">

    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'TeamBoard') }}</title>

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
    {{-- WCAG Skip Navigation Link --}}
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <div class="app-shell">
        {{-- Mobile Sidebar Backdrop --}}
        <div id="sidebar-backdrop" class="sidebar-backdrop" data-sidebar-close aria-hidden="true"></div>

        {{-- Sidebar Navigation --}}
        <aside id="app-sidebar" class="sidebar" aria-label="Main navigation">
            @include('layouts.partials.sidebar')
        </aside>

        {{-- Main Column --}}
        <div class="app-main">
            {{-- Top Header Bar --}}
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button"
                            class="menu-toggle-btn"
                            data-sidebar-open
                            aria-controls="app-sidebar"
                            aria-expanded="false"
                            aria-label="Open navigation menu">
                        &#9776;
                    </button>

                    <form action="{{ route('directory.index') }}" method="GET" role="search" class="search-form">
                        <label for="global-search" class="sr-only">Search employees, announcements, or documents</label>
                        <svg class="search-icon" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <input id="global-search"
                               name="q"
                               type="search"
                               class="search-input"
                               value="{{ request('q') }}"
                               placeholder="Search staff, notices, docs...">
                    </form>
                </div>

                <div class="topbar-right">
                    <a href="{{ route('announcements.create') }}" class="btn btn-primary">
                        + Post Notice
                    </a>

                    <div class="dropdown">
                        <button type="button"
                                class="user-trigger"
                                data-dropdown-toggle="user-menu"
                                aria-expanded="false"
                                aria-haspopup="true">
                            <span class="user-avatar">
                                {{ strtoupper(substr(auth()->user()->name ?? 'TB', 0, 2)) }}
                            </span>
                            <span class="user-meta">
                                <span class="user-name">{{ auth()->user()->name ?? 'Staff Member' }}</span>
                                <span class="user-role">{{ auth()->user()->role ?? 'Employee' }}</span>
                            </span>
                        </button>

                        <div id="user-menu" class="dropdown-menu" data-dropdown-menu role="menu">
                            <a href="{{ route('profile.show') }}" class="dropdown-item" role="menuitem">My Profile</a>
                            <a href="{{ route('login') }}" class="dropdown-item" role="menuitem">Sign In Page</a>
                            <div class="dropdown-divider"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item dropdown-item-danger" role="menuitem">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Main Workspace --}}
            <main id="main-content" class="page-content">
                <div class="container">
                    @if (session('success'))
                        <x-alert type="success" :message="session('success')" />
                    @endif
                    @if (session('error'))
                        <x-alert type="error" :message="session('error')" />
                    @endif
                    @if (session('warning'))
                        <x-alert type="warning" :message="session('warning')" />
                    @endif
                    @if (session('info'))
                        <x-alert type="info" :message="session('info')" />
                    @endif

                    @yield('content')
                </div>
            </main>

            {{-- Footer --}}
            <footer class="app-footer">
                <div class="footer-inner">
                    <span>&copy; {{ date('Y') }} {{ config('app.name', 'TeamBoard') }} Internal Intranet.</span>
                    <span>CENP6310 — Intranet Systems Development</span>
                </div>
            </footer>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
