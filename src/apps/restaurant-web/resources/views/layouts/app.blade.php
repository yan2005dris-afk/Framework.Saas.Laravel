<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Restaurant OS') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="restaurant-app">
    <div class="app-frame" x-data="{ sidebarOpen: false }">
        <button class="sidebar-scrim" type="button" aria-label="Close navigation" x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak></button>
        @include('layouts.navigation')

        <div class="app-main">
            <header class="topbar">
                <button class="mobile-menu-button" type="button" aria-label="Open navigation" @click="sidebarOpen = true">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                @php
                    $currentPage = trim($__env->yieldContent('page-title')) ?: (request()->routeIs('products.*') ? 'Menu & products' : (request()->routeIs('staff.*') ? 'Team' : (request()->routeIs('profile.*') ? 'Account settings' : 'Restaurant workspace')));
                @endphp
                <div class="topbar-context">
                    <span class="topbar-eyebrow">{{ Auth::user()->tenant?->name ?? 'Restaurant' }}</span>
                    <span class="topbar-divider">/</span>
                    <span class="topbar-current">{{ $currentPage }}</span>
                </div>
                <div class="topbar-user">
                    <span class="topbar-date">{{ now()->translatedFormat('D, d M') }}</span>
                    <span class="avatar" aria-hidden="true">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
                    <span class="user-name">{{ Auth::user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout-button" type="submit">{{ __('Log out') }}</button>
                    </form>
                </div>
            </header>

            <main class="page-content">
                @isset($header)
                    <div class="page-heading">{{ $header }}</div>
                @endisset
                {{ $slot }}
            </main>
            <footer class="app-footer"><span>Restaurant operations</span><span>{{ Auth::user()->tenant?->name }}</span></footer>
        </div>
    </div>
    @livewireScriptConfig
</body>
</html>
