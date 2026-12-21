<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Restaurant OS') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=outfit:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>[x-cloak] { display: none !important; }</style>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('theme', {
                init() {
                    const savedTheme = localStorage.getItem('theme');
                    this.theme = savedTheme === 'dark' ? 'dark' : 'light';
                    this.updateTheme();
                },
                theme: 'light',
                resolvedTheme: 'light',
                set(value) {
                    value = value === 'dark' ? 'dark' : 'light';
                    this.theme = value;
                    localStorage.setItem('theme', value);
                    this.updateTheme();
                },
                toggle() {
                    this.set(this.resolvedTheme === 'dark' ? 'light' : 'dark');
                },
                updateTheme() {
                    const html = document.documentElement;
                    const isDark = this.theme === 'dark';
                    html.classList.toggle('dark', isDark);
                    this.resolvedTheme = isDark ? 'dark' : 'light';
                    html.dataset.theme = this.resolvedTheme;
                    html.style.colorScheme = this.resolvedTheme;
                }
            });

            Alpine.store('sidebar', {
                isExpanded: false,
                isMobileOpen: false,
                isHovered: false,

                init() {
                    const savedState = localStorage.getItem('sidebarExpanded');
                    this.isExpanded = window.innerWidth >= 1024
                        ? (savedState === null ? true : savedState === 'true')
                        : false;
                    this.isMobileOpen = false;

                    window.addEventListener('resize', () => this.handleResize());

                    // En navegación SPA (wire:navigate) el drawer móvil debe cerrarse solo,
                    // porque el sidebar persistido no se vuelve a renderizar.
                    document.addEventListener('livewire:navigated', () => this.setMobileOpen(false));
                },

                isVisible() {
                    return this.isExpanded || this.isHovered || this.isMobileOpen;
                },

                handleResize() {
                    if (window.innerWidth < 1024) {
                        this.isMobileOpen = false;
                    } else {
                        const savedState = localStorage.getItem('sidebarExpanded');
                        this.isExpanded = savedState === null ? true : savedState === 'true';
                    }
                },

                toggleExpanded() {
                    this.isExpanded = !this.isExpanded;
                    this.isMobileOpen = false;

                    if (window.innerWidth >= 1024) {
                        localStorage.setItem('sidebarExpanded', this.isExpanded);
                    }
                },

                toggleMobileOpen() {
                    this.isMobileOpen = !this.isMobileOpen;
                },

                setMobileOpen(value) {
                    this.isMobileOpen = value;
                },

                setHovered(value) {
                    if (window.innerWidth >= 1024 && !this.isExpanded) {
                        this.isHovered = value;
                    }
                }
            });
        });

        // Aplica el tema guardado antes de renderizar para evitar parpadeo.
        (function () {
            const isDark = localStorage.getItem('theme') === 'dark';
            document.documentElement.classList.toggle('dark', isDark);
            document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
        })();
    </script>
</head>

<body class="restaurant-app min-h-screen">
    <div class="min-h-screen lg:flex" x-data
        :class="{ 'sidebar-expanded': $store.sidebar.isExpanded || $store.sidebar.isMobileOpen }">
        @include('layouts.backdrop')
        @include('layouts.sidebar')

        <div class="min-w-0 flex-1 transition-all duration-300 ease-in-out ltr:lg:ml-[80px] [.sidebar-expanded_&]:ltr:lg:ml-[260px]">
            @include('layouts.app-header')

            <main class="mx-auto w-full max-w-[1180px] p-4 md:p-6">
                @isset($header)
                    <div class="mb-6">{{ $header }}</div>
                @endisset

                {{ $slot }}
            </main>

            <footer class="mx-auto flex w-full max-w-[1180px] items-center justify-between px-4 pt-2 pb-6 text-[10px] tracking-[0.08em] text-gray-400 uppercase md:px-6">
                <span>Restaurant operations</span>
                <span>{{ Auth::user()?->tenant?->name }}</span>
            </footer>
        </div>
    </div>

    @livewireScriptConfig
</body>
</html>
