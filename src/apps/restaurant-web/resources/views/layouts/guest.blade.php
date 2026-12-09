<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Restaurant OS') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=outfit:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="guest-app">
    @php
        $isMenu = request()->routeIs('orders.public.catalog');
        $isRegister = request()->routeIs('register');
        $isGuestAuth = request()->routeIs('login', 'register', 'password.*');
    @endphp
    @if ($isGuestAuth)
        <main class="auth-shell">
            <aside class="auth-story">
                <a class="guest-brand" href="{{ url('/') }}" wire:navigate><span class="brand-mark"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M8 4v8M12 4v8M16 4v8M12 12v16M23 4v24M23 4c4 3 5 8 0 11"/></svg></span><span>{{ config('app.name', 'Restaurant OS') }}</span></a>
                <div class="story-copy">
                    <p class="eyebrow">{{ $isRegister ? 'A better way to run service' : 'Welcome back' }}</p>
                    <h1>{{ $isRegister ? 'Make room for the good stuff.' : 'Your restaurant, in rhythm.' }}</h1>
                    <p>{{ $isRegister ? 'Bring orders, menu and your team into one calm workspace.' : 'Pick up where your team left off and keep every order moving.' }}</p>
                </div>
                <div class="story-stamp" aria-hidden="true"><span>GOOD<br>FOOD<br>GOOD<br>FLOW</span><i>✳</i></div>
                <span class="story-caption">TOOLS FOR THE PEOPLE BEHIND THE PASS</span>
            </aside>
            <section class="auth-form-panel">
                <div class="auth-mobile-brand"><a class="guest-brand" href="{{ url('/') }}" wire:navigate><span class="brand-mark"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M8 4v8M12 4v8M16 4v8M12 12v16M23 4v24M23 4c4 3 5 8 0 11"/></svg></span><span>{{ config('app.name', 'Restaurant OS') }}</span></a></div>
                <div class="auth-form-content">
                    <p class="eyebrow">{{ $isRegister ? 'GET STARTED' : 'YOUR WORKSPACE' }}</p>
                    <h2>{{ $isRegister ? 'Create your restaurant' : 'Sign in to your account' }}</h2>
                    <p class="auth-intro">{{ $isRegister ? 'Set up your organization and invite your team later.' : 'Use the account connected to this restaurant.' }}</p>
                    {{ $slot }}
                </div>
                <p class="auth-footnote">A little more ease behind the scenes.</p>
            </section>
        </main>
    @else
        <header class="guest-topbar">
            <a class="guest-brand" href="{{ url('/') }}" wire:navigate><span class="brand-mark"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M8 4v8M12 4v8M16 4v8M12 12v16M23 4v24M23 4c4 3 5 8 0 11"/></svg></span><span>{{ $isMenu ? $tenant->name : config('app.name', 'Restaurant OS') }}</span></a>
            <div class="guest-top-actions">
                @if ($isMenu)
                    <span class="menu-open-note"><span></span> Order online</span>
                @else
                    @auth
                        <a href="{{ route('dashboard') }}" class="guest-top-link" wire:navigate>Workspace <span aria-hidden="true">↗</span></a>
                    @else
                        <a href="{{ route('login') }}" class="guest-top-link" wire:navigate>Team sign in <span aria-hidden="true">↗</span></a>
                    @endauth
                @endif
            </div>
        </header>
        <main class="guest-content {{ $isMenu ? 'menu-guest-content' : 'landing-guest-content' }}">{{ $slot }}</main>
        <footer class="guest-footer"><span>{{ $isMenu ? $tenant->name : 'Restaurant operations' }}</span><span>MADE FOR GOOD SERVICE <b>✳</b></span></footer>
    @endif
    @livewireScriptConfig
</body>
</html>
