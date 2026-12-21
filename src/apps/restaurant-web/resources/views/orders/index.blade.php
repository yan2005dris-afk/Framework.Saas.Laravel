@section('page-title', 'Orders')
<x-app-layout>
    <section class="orders-page">
        <div class="operations-intro">
            <div><p class="eyebrow">THE PASS · ORDER MANAGEMENT</p><h1>Orders<span>.</span></h1><p>Every ticket, from the first ping to the final plate.</p></div>
            @can('create', \App\Models\Order::class)<a href="{{ route('orders.create') }}" class="button-primary" wire:navigate><span class="button-plus">＋</span> New order</a>@endcan
        </div>

        @if (session('status'))<div class="operation-alert operation-success" role="status"><span aria-hidden="true">✓</span>{{ session('status') }}</div>@endif

        <div class="order-toolbar">
            <div class="order-view-links" aria-label="Order views">
                <a class="order-view-link is-current" href="{{ route('orders.index') }}" wire:navigate>All orders</a>
                @can('viewCashierBoard', \App\Models\Order::class)<a class="order-view-link" href="{{ route('orders.cashier') }}" wire:navigate>Cashier <span class="view-link-arrow">↗</span></a>@endcan
                @can('viewKitchenBoard', \App\Models\Order::class)<a class="order-view-link" href="{{ route('orders.kitchen') }}" wire:navigate>Kitchen <span class="view-link-arrow">↗</span></a>@endcan
            </div>
            <form method="GET" class="order-filters" aria-label="Filter orders">
                <label><span class="sr-only">Status</span><select name="status"><option value="">All statuses</option>@foreach (\App\Models\Order::STATUSES as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                <label><span class="sr-only">From date</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="From date"></label>
                <label><span class="sr-only">To date</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="To date"></label>
                <button type="submit" class="filter-submit">Filter</button>
            </form>
        </div>

        <section class="orders-panel order-list-panel" aria-labelledby="orders-table-title">
            <div class="panel-heading"><div><p class="eyebrow">YOUR TICKETS</p><h2 id="orders-table-title">All orders</h2></div><span class="result-count">{{ $orders->total() }} {{ \Illuminate\Support\Str::plural('order', $orders->total()) }}</span></div>
            @if ($orders->isEmpty())
                <div class="orders-empty"><span class="empty-illustration" aria-hidden="true"><svg viewBox="0 0 64 64"><path d="M12 23h40l-4 30H16l-4-30ZM20 23a12 12 0 0 1 24 0M22 34h20"/></svg></span><h3>No orders in this view</h3><p>Try changing the filters or create an order to get the kitchen moving.</p>@can('create', \App\Models\Order::class)<a href="{{ route('orders.create') }}" class="text-link" wire:navigate>Create an order <span aria-hidden="true">→</span></a>@endcan</div>
            @else
                <div class="orders-table-wrap"><table class="orders-table order-index-table"><thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Status</th><th scope="col">Total</th><th scope="col" class="hidden sm:table-cell">Placed</th><th scope="col"><span class="sr-only">Open order</span></th></tr></thead><tbody>
                    @foreach ($orders as $order)
                        <tr><td><a class="order-number" href="{{ route('orders.show', $order) }}" wire:navigate>#{{ $order->id }}</a></td><td><span class="customer-name">{{ $order->customer->name }}</span><span class="customer-contact">{{ $order->customer->email ?? $order->customer->phone }}</span></td><td><span @class(['status-pill', 'status-pending' => $order->status === 'pending', 'status-preparing' => $order->status === 'preparing', 'status-ready' => $order->status === 'ready', 'status-completed' => $order->status === 'completed', 'status-cancelled' => $order->status === 'cancelled'])>{{ ucfirst($order->status) }}</span></td><td class="order-amount">${{ number_format((float) $order->total, 2) }}</td><td class="order-time hidden sm:table-cell">{{ $order->created_at->format('d M · H:i') }}</td><td class="row-action"><a href="{{ route('orders.show', $order) }}" aria-label="Open order #{{ $order->id }}" wire:navigate>→</a></td></tr>
                    @endforeach
                </tbody></table></div>
                <div class="orders-pagination">{{ $orders->links() }}</div>
            @endif
        </section>
    </section>
</x-app-layout>
