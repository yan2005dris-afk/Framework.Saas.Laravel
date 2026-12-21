@php
    $user = Auth::user();

    $currentPage = match (true) {
        request()->routeIs('dashboard') => 'Dashboard',
        request()->routeIs('orders.cashier') => 'Caja',
        request()->routeIs('orders.kitchen') => 'Cocina',
        request()->routeIs('orders.create') => 'Nuevo pedido',
        request()->routeIs('orders.show') => 'Detalle del pedido',
        request()->routeIs('orders.*') => 'Pedidos',
        request()->routeIs('products.*') => 'Productos',
        request()->routeIs('reservations.index') => 'Reservas',
        request()->routeIs('reservations.tables') => 'Mesas',
        request()->routeIs('staff.*') => 'Equipo',
        request()->routeIs('profile.*') => 'Cuenta',
        default => 'Workspace',
    };
@endphp

<header class="sticky top-0 z-30 flex w-full border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
    <div class="mx-auto flex w-full max-w-[1180px] grow flex-col items-center justify-between lg:flex-row lg:px-4">
        <!-- Izquierda -->
        <div class="flex w-full items-center justify-between gap-2 border-b border-gray-200 px-4 py-2 sm:gap-4 lg:justify-normal lg:border-b-0 lg:px-0 lg:py-2.5 dark:border-gray-800">
            <button type="button" @click.stop="$store.sidebar.toggleExpanded()"
                class="hidden size-9 items-center justify-center rounded-lg border border-gray-200 text-gray-500 transition hover:bg-gray-50 lg:inline-flex dark:border-gray-800 dark:text-gray-400 dark:hover:bg-white/5"
                aria-label="Alternar menú lateral">
                <x-icon name="menu" class="size-4.5" />
            </button>

            <button type="button" @click.stop="$store.sidebar.toggleMobileOpen()"
                class="inline-flex size-9 items-center justify-center rounded-lg border border-gray-200 text-gray-500 transition hover:bg-gray-50 lg:hidden dark:border-gray-800 dark:text-gray-400 dark:hover:bg-white/5"
                aria-label="Abrir menú">
                <x-icon name="menu" class="size-4.5" />
            </button>

            <div class="min-w-0 flex-1 lg:flex-none">
                <span class="text-[10px] text-gray-500 dark:text-gray-400">{{ $user->tenant?->name ?? 'Restaurant' }}</span>
                <span class="mx-1 text-gray-300 dark:text-gray-700">/</span>
                <span class="text-[11px] font-semibold text-gray-800 dark:text-white/90">{{ $currentPage }}</span>
            </div>
        </div>

        <!-- Derecha -->
        <div class="flex items-center justify-between gap-3 px-4 py-2.5 lg:justify-end lg:px-0">
            <button type="button" @click="$store.theme.toggle()"
                class="inline-flex size-9 items-center justify-center rounded-lg border border-gray-200 text-gray-500 transition hover:bg-gray-50 dark:border-gray-800 dark:text-gray-400 dark:hover:bg-white/5"
                aria-label="Cambiar tema">
                <x-icon name="sun" class="size-4.5" x-show="$store.theme.resolvedTheme === 'dark'" />
                <x-icon name="moon" class="size-4.5" x-show="$store.theme.resolvedTheme !== 'dark'" />
            </button>

            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" @click="open = ! open"
                    class="flex items-center gap-2.5 rounded-lg p-1 text-left transition hover:bg-gray-50 dark:hover:bg-white/5">
                    <span class="grid size-8 place-items-center rounded-full bg-brand-50 text-[13px] font-semibold text-brand-600 dark:bg-brand-500/12 dark:text-brand-400">
                        {{ mb_substr($user->name, 0, 1) }}
                    </span>
                    <span class="hidden sm:block">
                        <span class="block text-[13px] font-medium text-gray-800 dark:text-white/90">{{ $user->name }}</span>
                        <span class="block text-[11px] text-gray-500 capitalize dark:text-gray-400">{{ $user->role }}</span>
                    </span>
                    <x-icon name="chevron-down" class="size-4 text-gray-400 transition-transform duration-200"
                        x-bind:class="{ 'rotate-180': open }" />
                </button>

                <div x-show="open" x-cloak x-transition
                    class="absolute right-0 z-50 mt-2 w-60 rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-800 dark:bg-gray-dark">
                    <div class="border-b border-gray-100 px-3 py-2 dark:border-gray-800">
                        <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ $user->name }}</p>
                        <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                    </div>

                    <a href="{{ route('profile.edit') }}" class="menu-dropdown-item menu-dropdown-item-inactive mt-1" wire:navigate>
                        <x-icon name="user" class="size-4" />
                        Cuenta y perfil
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="menu-dropdown-item menu-dropdown-item-inactive w-full">
                            <x-icon name="logout" class="size-4" />
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
