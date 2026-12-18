<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f7f5">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Campus Desk') · Campus Desk</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="Campus Desk home">
                <span class="brand-mark">c<span>.</span></span>
                <span class="brand-name">campus<span>desk</span></span>
            </a>
            <p class="nav-label">WORKSPACE</p>
            <nav class="main-nav" aria-label="Main navigation">
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="nav-icon">⌂</span> Overview</a>
                @auth
                @if(auth()->user()->role === 'student')
                <a href="{{ route('students.index') }}" class="nav-link {{ request()->routeIs('students.*') ? 'active' : '' }}"><span class="nav-icon">♙</span> My details</a>
                <a href="{{ route('my-courses') }}" class="nav-link {{ request()->routeIs('my-courses') ? 'active' : '' }}"><span class="nav-icon">▤</span> My courses</a>
                @else
                <a href="{{ route('students.index') }}" class="nav-link {{ request()->routeIs('students.*') ? 'active' : '' }}"><span class="nav-icon">♙</span> Students</a>
                <a href="{{ route('courses.index') }}" class="nav-link {{ request()->routeIs('courses.*') ? 'active' : '' }}"><span class="nav-icon">▤</span> Courses</a>
                @endif
                @endauth
                @guest
                <a href="{{ route('register') }}" class="nav-link {{ request()->routeIs('register') ? 'active' : '' }}"><span class="nav-icon">＋</span> Register</a>
                <a href="{{ route('login') }}" class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}"><span class="nav-icon">↪</span> Login</a>
                @endguest
            </nav>
            <div class="sidebar-bottom">
                @auth
                <div class="workspace-card"><span class="workspace-icon">✦</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></div></div>
                <form method="POST" action="{{ route('logout') }}" class="sidebar-logout">@csrf<button class="button button-secondary" type="submit">Log out</button></form>
                @endauth
                @guest
                <div class="workspace-card"><span class="workspace-icon">✦</span><div><strong>Training institute</strong><small>Workspace</small></div></div>
                @endguest
            </div>
        </aside>
        <main class="main-area">
            <header class="topbar">
                <div class="breadcrumb">Workspace <span>/</span> <strong>@yield('section', 'Overview')</strong></div>
                <div class="topbar-right"><span class="status-dot"></span><span>All changes saved</span><span class="topbar-divider"></span><span class="today">{{ now()->format('D, M j') }}</span></div>
            </header>
            <div class="page-content">
                <x-alert />
                @yield('content')
            </div>
            <footer class="footer"><span>Campus Desk</span><span>Made for better learning experiences <span class="footer-heart">♥</span></span></footer>
        </main>
    </div>
    @stack('scripts')
</body>
</html>
