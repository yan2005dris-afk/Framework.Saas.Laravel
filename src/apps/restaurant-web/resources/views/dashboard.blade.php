@section('page-title', 'Overview')
<x-app-layout>
    <section class="dashboard-page" aria-labelledby="dashboard-title">
        <div class="dashboard-intro">
            <div>
                <p class="eyebrow">{{ now()->translatedFormat('l, d F Y') }}</p>
                <h1 id="dashboard-title">Good service starts here<span class="title-period">.</span></h1>
                <p class="dashboard-subtitle">A clear view of what’s happening at {{ $tenant->name }} today.</p>
            </div>
            <a href="{{ route('orders.index') }}" class="button-primary">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                View orders
            </a>
        </div>

        <div class="metric-grid" aria-label="Today's restaurant activity">
            <article class="metric-card metric-card-featured">
                <span class="metric-label">Orders today</span>
                <span class="metric-value">{{ number_format($ordersToday) }}</span>
                <span class="metric-footnote"><span class="metric-marker marker-lime"></span> Since midnight</span>
                <span class="metric-art metric-art-plate" aria-hidden="true"></span>
            </article>
            <article class="metric-card">
                <span class="metric-label">In progress</span>
                <span class="metric-value">{{ number_format($openOrders) }}</span>
                <span class="metric-footnote"><span class="metric-marker marker-coral"></span> Needs attention</span>
            </article>
            <article class="metric-card metric-card-note">
                <span class="metric-label">Your workspace</span>
                <span class="service-status">Operations</span>
                <span class="metric-footnote">Orders, menu and team in one place</span>
                <span class="metric-art metric-art-sun" aria-hidden="true">✳</span>
            </article>
        </div>

        <section class="orders-panel" aria-labelledby="recent-orders-title">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow">THE PASS</p>
                    <h2 id="recent-orders-title">Recent orders</h2>
                </div>
                <a class="text-link" href="{{ route('orders.index') }}">All orders <span aria-hidden="true">↗</span></a>
            </div>
            @if ($recentOrders->isEmpty())
                <div class="orders-empty">
                    <span class="empty-illustration" aria-hidden="true"><svg viewBox="0 0 64 64"><path d="M12 23h40l-4 30H16l-4-30ZM20 23a12 12 0 0 1 24 0M22 34h20"/></svg></span>
                    <h3>It’s quiet for now</h3>
                    <p>New orders will show up here as soon as guests place them.</p>
                    @can('viewAny', \App\Models\Order::class)<a href="{{ route('orders.index') }}" class="text-link">Go to orders <span aria-hidden="true">→</span></a>@endcan
                </div>
            @else
                <div class="orders-table-wrap">
                    <table class="orders-table">
                        <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Placed</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Open order</span></th></tr></thead>
                        <tbody>
                        @foreach ($recentOrders as $order)
                            <tr>
                                <td><a class="order-number" href="{{ route('orders.show', $order) }}">#{{ $order->id }}</a></td>
                                <td><span class="customer-name">{{ $order->customer?->name ?? 'Guest' }}</span></td>
                                <td class="order-time">{{ $order->created_at->format('H:i') }}</td>
                                <td><span @class(['status-pill', 'status-pending' => $order->status === 'pending', 'status-preparing' => $order->status === 'preparing', 'status-ready' => $order->status === 'ready', 'status-completed' => $order->status === 'completed', 'status-cancelled' => $order->status === 'cancelled'])>{{ ucfirst($order->status) }}</span></td>
                                <td class="row-action"><a href="{{ route('orders.show', $order) }}" aria-label="Open order #{{ $order->id }}">→</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="dashboard-shortcuts">
            @can('viewCashierBoard', \App\Models\Order::class)
                <a href="{{ route('orders.cashier') }}" class="shortcut-card"><span class="shortcut-icon shortcut-coral">↗</span><span><strong>Cashier board</strong><small>Review and move orders along</small></span><span class="shortcut-arrow">→</span></a>
            @endcan
            @can('viewKitchenBoard', \App\Models\Order::class)
                <a href="{{ route('orders.kitchen') }}" class="shortcut-card"><span class="shortcut-icon shortcut-lime">✳</span><span><strong>Kitchen board</strong><small>Keep every ticket moving</small></span><span class="shortcut-arrow">→</span></a>
            @endcan
            @if (Auth::user()->hasRole(\App\Models\User::ROLE_OWNER))
                <a href="{{ route('products.index') }}" class="shortcut-card"><span class="shortcut-icon shortcut-ink">＋</span><span><strong>Update your menu</strong><small>Manage dishes and availability</small></span><span class="shortcut-arrow">→</span></a>
            @endif
        </div>
    </section>
</x-app-layout>
