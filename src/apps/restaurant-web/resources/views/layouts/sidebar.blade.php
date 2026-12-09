@php
    $user = Auth::user();
    $ordersActive = request()->routeIs('orders.*');
@endphp

<aside id="sidebar"
    class="fixed start-0 top-0 z-50 mt-0 flex h-screen w-[80px] flex-col border-r border-gray-200 bg-white px-4 text-gray-900 transition-all duration-300 ease-in-out [.sidebar-expanded_&]:min-w-[260px] dark:border-gray-800 dark:bg-gray-900 max-lg:w-[260px] max-lg:-translate-x-full max-lg:duration-200"
    x-data="{
        openSubmenus: {},
        toggleSubmenu(key) {
            const newState = !this.openSubmenus[key];
            if (newState) { this.openSubmenus = {}; }
            this.openSubmenus[key] = newState;
        },
        isSubmenuOpen(key) { return this.openSubmenus[key] || false; },
    }"
    :class="{
        'max-lg:translate-x-0!': $store.sidebar.isMobileOpen,
        'lg:min-w-[260px]': $store.sidebar.isHovered && ! $store.sidebar.isExpanded && ! $store.sidebar.isMobileOpen,
    }"
    @mouseenter="if (!$store.sidebar.isExpanded) $store.sidebar.setHovered(true)"
    @mouseleave="$store.sidebar.setHovered(false)">

    <!-- Marca -->
    <div class="flex items-center gap-2 py-5"
        :class="$store.sidebar.isVisible() ? 'justify-between' : 'justify-center'">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand-500 text-white">
                <x-icon name="utensils" class="size-4.5" />
            </span>
            <span x-show="$store.sidebar.isVisible()" class="block min-w-0">
                <span class="block truncate text-[13px] font-semibold text-gray-900 dark:text-white">{{ $user->tenant?->name ?? 'Restaurant OS' }}</span>
                <span class="block text-[9px] font-medium tracking-[0.14em] text-gray-500 uppercase">Operations</span>
            </span>
        </a>
    </div>

    <!-- Navegación -->
    <div class="no-scrollbar flex flex-col overflow-y-auto overscroll-contain duration-300 ease-linear">
        <nav class="mb-4">
            <div class="flex flex-col gap-3">

                <!-- Operación -->
                <div>
                    <h2 class="mb-2 text-[10px] leading-4 font-medium tracking-[0.12em] text-gray-500 uppercase" x-show="$store.sidebar.isVisible()">Operación</h2>
                    <ul class="flex flex-col gap-0.5">
                        <li>
                            <a href="{{ route('dashboard') }}"
                                class="menu-item {{ request()->routeIs('dashboard') ? 'menu-item-active' : 'menu-item-inactive' }}"
                                :class="!$store.sidebar.isVisible() ? 'lg:justify-center' : 'justify-start'">
                                <span class="{{ request()->routeIs('dashboard') ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}">
                                    <x-icon name="grid" class="size-4.5" />
                                </span>
                                <span class="menu-item-text" x-show="$store.sidebar.isVisible()">Dashboard</span>
                            </a>
                        </li>

                        <li>
                            <button type="button" @click="toggleSubmenu('orders')"
                                class="menu-item {{ $ordersActive ? 'menu-item-active' : 'menu-item-inactive' }}"
                                :class="!$store.sidebar.isVisible() ? 'lg:justify-center' : 'justify-start'">
                                <span class="{{ $ordersActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}">
                                    <x-icon name="orders" class="size-4.5" />
                                </span>
                                <span class="menu-item-text" x-show="$store.sidebar.isVisible()">Pedidos</span>
                                <x-icon name="chevron-down" x-show="$store.sidebar.isVisible()"
                                    class="ms-auto size-4 transition-transform duration-200"
                                    x-bind:class="{ 'rotate-180 text-brand-500': isSubmenuOpen('orders') }" />
                            </button>

                            <div x-show="isSubmenuOpen('orders') && $store.sidebar.isVisible()" x-cloak>
                                <ul class="mt-1.5 space-y-0.5 ltr:ml-8">
                                    <li>
                                        <a href="{{ route('orders.index') }}"
                                            class="menu-dropdown-item {{ request()->routeIs('orders.index', 'orders.show') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}">
                                            Todos los pedidos
                                        </a>
                                    </li>
                                    @can('create', \App\Models\Order::class)
                                        <li>
                                            <a href="{{ route('orders.create') }}"
                                                class="menu-dropdown-item {{ request()->routeIs('orders.create') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}">
                                                Nuevo pedido
                                            </a>
                                        </li>
                                    @endcan
                                    @can('viewCashierBoard', \App\Models\Order::class)
                                        <li>
                                            <a href="{{ route('orders.cashier') }}"
                                                class="menu-dropdown-item {{ request()->routeIs('orders.cashier') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}">
                                                Caja
                                            </a>
                                        </li>
                                    @endcan
                                    @can('viewKitchenBoard', \App\Models\Order::class)
                                        <li>
                                            <a href="{{ route('orders.kitchen') }}"
                                                class="menu-dropdown-item {{ request()->routeIs('orders.kitchen') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}">
                                                Cocina
                                            </a>
                                        </li>
                                    @endcan
                                </ul>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Gestión -->
                @if (Gate::check('viewAny', \App\Models\Product::class) || Gate::check('viewAny', \App\Models\Reservation::class) || Gate::check('viewAny', \App\Models\DiningTable::class) || Gate::check('manageStaff', \App\Models\User::class))
                    <div>
                        <h2 class="mb-2 text-[10px] leading-4 font-medium tracking-[0.12em] text-gray-500 uppercase" x-show="$store.sidebar.isVisible()">Gestión</h2>
                        <ul class="flex flex-col gap-0.5">
                            @can('viewAny', \App\Models\Product::class)
                                <li>
                                    <a href="{{ route('products.index') }}"
                                        class="menu-item {{ request()->routeIs('products.*') ? 'menu-item-active' : 'menu-item-inactive' }}"
                                        :class="!$store.sidebar.isVisible() ? 'lg:justify-center' : 'justify-start'">
                                        <span class="{{ request()->routeIs('products.*') ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}">
                                            <x-icon name="box" class="size-4.5" />
                                        </span>
                                        <span class="menu-item-text" x-show="$store.sidebar.isVisible()">Productos</span>
                                    </a>
                                </li>
                            @endcan

                            @can('viewAny', \App\Models\Reservation::class)
                                <li>
                                    <a href="{{ route('reservations.index') }}"
                                        class="menu-item {{ request()->routeIs('reservations.index') ? 'menu-item-active' : 'menu-item-inactive' }}"
                                        :class="!$store.sidebar.isVisible() ? 'lg:justify-center' : 'justify-start'">
                                        <span class="{{ request()->routeIs('reservations.index') ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}">
                                            <x-icon name="calendar" class="size-4.5" />
                                        </span>
                                        <span class="menu-item-text" x-show="$store.sidebar.isVisible()">Reservas</span>
                                    </a>
                                </li>
                            @endcan

                            @can('viewAny', \App\Models\DiningTable::class)
                                <li>
                                    <a href="{{ route('reservations.tables') }}"
                                        class="menu-item {{ request()->routeIs('reservations.tables') ? 'menu-item-active' : 'menu-item-inactive' }}"
                                        :class="!$store.sidebar.isVisible() ? 'lg:justify-center' : 'justify-start'">
                                        <span class="{{ request()->routeIs('reservations.tables') ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}">
                                            <x-icon name="table" class="size-4.5" />
                                        </span>
                                        <span class="menu-item-text" x-show="$store.sidebar.isVisible()">Mesas</span>
                                    </a>
                                </li>
                            @endcan

                            @can('manageStaff', \App\Models\User::class)
                                <li>
                                    <a href="{{ route('staff.index') }}"
                                        class="menu-item {{ request()->routeIs('staff.*') ? 'menu-item-active' : 'menu-item-inactive' }}"
                                        :class="!$store.sidebar.isVisible() ? 'lg:justify-center' : 'justify-start'">
                                        <span class="{{ request()->routeIs('staff.*') ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}">
                                            <x-icon name="users" class="size-4.5" />
                                        </span>
                                        <span class="menu-item-text" x-show="$store.sidebar.isVisible()">Equipo</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                @endif
            </div>
        </nav>

        <!-- Widget inferior -->
        <div class="mt-auto pb-4" x-show="$store.sidebar.isVisible()" x-transition>
            <div class="rounded-xl border border-gray-200 p-2.5 dark:border-gray-800">
                <div class="flex items-center gap-2.5">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-50 text-[13px] font-semibold text-brand-600 dark:bg-brand-500/12 dark:text-brand-400">
                        {{ mb_substr($user->name, 0, 1) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-medium text-gray-800 dark:text-white/90">{{ $user->name }}</p>
                        <p class="truncate text-[11px] text-gray-500 capitalize dark:text-gray-400">{{ $user->role }}</p>
                    </div>
                </div>
                <a href="{{ route('profile.edit') }}" class="menu-dropdown-item menu-dropdown-item-inactive mt-1.5 text-xs">
                    <x-icon name="user" class="size-4" />
                    Cuenta y perfil
                </a>
            </div>
            <p class="mt-3 px-1 text-[9px] font-semibold tracking-[0.14em] text-gray-500 uppercase">Restaurant OS · 1.0</p>
        </div>
    </div>
</aside>
