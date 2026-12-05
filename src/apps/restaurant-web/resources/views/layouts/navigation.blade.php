@php($user = Auth::user())
<aside class="sidebar" :class="{ 'sidebar-open': sidebarOpen }" aria-label="{{ __('Main navigation') }}">
    <a class="brand-lockup" href="{{ route('dashboard') }}" aria-label="{{ __('Restaurant home') }}">
        <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M8 4v8M12 4v8M16 4v8M12 12v16M23 4v24M23 4c4 3 5 8 0 11"/></svg></span>
        <span class="brand-copy"><strong>{{ $user->tenant?->name ?? 'Restaurant' }}</strong><small>OPERATIONS</small></span>
    </a>

    <div class="sidebar-section-label">WORKSPACE</div>
    <nav class="sidebar-nav" aria-label="{{ __('Restaurant workspace') }}">
        <a href="{{ route('dashboard') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('dashboard')]) @click="sidebarOpen = false">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="11" width="7" height="10" rx="1"/><rect x="3" y="14" width="8" height="7" rx="1"/></svg>
            <span>Overview</span>
        </a>
        @if ($user->hasRole(\App\Models\User::ROLE_OWNER, \App\Models\User::ROLE_CASHIER, \App\Models\User::ROLE_KITCHEN))
            <a href="{{ route('orders.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('orders.index', 'orders.show')]) @click="sidebarOpen = false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4h10l2 4v12H5V8l2-4Z"/><path d="M5 9h14M9 13h6M9 17h4"/></svg><span>Orders</span>
            </a>
        @endif
        @can('viewCashierBoard', \App\Models\Order::class)
            <a href="{{ route('orders.cashier') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('orders.cashier')]) @click="sidebarOpen = false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM8 9h8M8 13h5M8 17h3"/></svg><span>Cashier board</span><span class="nav-dot nav-dot-coral"></span>
            </a>
        @endcan
        @can('viewKitchenBoard', \App\Models\Order::class)
            <a href="{{ route('orders.kitchen') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('orders.kitchen')]) @click="sidebarOpen = false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 20h14M7 20V9a5 5 0 0 1 10 0v11M12 4V2M4 7 2 5M20 7l2-2"/></svg><span>Kitchen</span><span class="nav-dot nav-dot-lime"></span>
            </a>
        @endcan
    </nav>

    @if ($user->hasRole(\App\Models\User::ROLE_OWNER))
        <div class="sidebar-section-label sidebar-section-spaced">MANAGEMENT</div>
        <nav class="sidebar-nav" aria-label="{{ __('Restaurant management') }}">
            <a href="{{ route('products.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('products.*')]) @click="sidebarOpen = false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 8 8-4 8 4-8 4-8-4Z"/><path d="m4 12 8 4 8-4M4 16l8 4 8-4"/></svg><span>Menu & products</span>
            </a>
            <a href="{{ route('staff.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('staff.*')]) @click="sidebarOpen = false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3.5 20v-1a5.5 5.5 0 0 1 11 0v1M16 5.5a3 3 0 0 1 0 5.8M17 15a4.5 4.5 0 0 1 3.5 4.4v.6"/></svg><span>Team</span>
            </a>
            <a href="{{ route('reservations.tables') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('reservations.*')]) @click="sidebarOpen = false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="3" rx="1"/><path d="M6 10v9M18 10v9M3 19h18M8 4h8v3"/></svg><span>Reservations & tables</span>
            </a>
        </nav>
    @endif

    <div class="sidebar-bottom">
        <div class="shift-card"><span class="shift-indicator"></span><span><strong>Restaurant workspace</strong><small>Orders, menu and team</small></span></div>
        <a class="sidebar-link profile-link" href="{{ route('profile.edit') }}" @click="sidebarOpen = false">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Account settings</span>
        </a>
        <div class="sidebar-version">RESTAURANT OS <span>·</span> 1.0</div>
    </div>
</aside>
