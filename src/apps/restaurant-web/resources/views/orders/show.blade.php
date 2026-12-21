@section('page-title', 'Order #'.$order->id)
<x-app-layout>
    <section class="order-detail-page">
        <a class="back-link" href="{{ route('orders.index') }}" wire:navigate><span aria-hidden="true">←</span> All orders</a>
        @if (session('status'))<div class="operation-alert operation-success" role="status"><span aria-hidden="true">✓</span>{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="operation-alert operation-error" role="alert">{{ $errors->first() }}</div>@endif
        <div class="order-detail-heading"><div><p class="eyebrow">ORDER DETAILS · {{ $order->created_at->format('d M Y · H:i') }}</p><h1>Order <span>#{{ $order->id }}</span></h1></div><span @class(['status-pill status-pill-large', 'status-pending' => $order->status === 'pending', 'status-preparing' => $order->status === 'preparing', 'status-ready' => $order->status === 'ready', 'status-completed' => $order->status === 'completed', 'status-cancelled' => $order->status === 'cancelled'])>{{ ucfirst($order->status) }}</span></div>

        <div class="order-detail-grid">
            <div class="order-detail-main">
                <section class="detail-card" aria-labelledby="order-items-title">
                    <div class="detail-card-heading"><div><p class="eyebrow">THE TICKET</p><h2 id="order-items-title">Order items</h2></div><span>{{ $order->items->count() }} {{ \Illuminate\Support\Str::plural('item', $order->items->count()) }}</span></div>
                    <div class="detail-items-table"><div class="detail-items-head"><span>Item</span><span>Qty</span><span>Unit</span><span>Total</span></div>
                        @foreach ($order->items as $item)
                            <div class="detail-item-row"><span class="detail-item-name">{{ $item->product->name }}</span><span>{{ $item->quantity }}</span><span>${{ number_format((float) $item->unit_price, 2) }}</span><strong>${{ number_format((float) $item->subtotal, 2) }}</strong></div>
                        @endforeach
                    </div>
                    <div class="order-total-row"><span>Order total</span><strong>${{ number_format((float) $order->total, 2) }}</strong></div>
                </section>

                <section class="detail-card transition-card" aria-labelledby="order-progress-title">
                    <div class="detail-card-heading"><div><p class="eyebrow">KEEP IT MOVING</p><h2 id="order-progress-title">Update status</h2></div></div>
                    @php($nextStatuses = ['pending' => ['preparing', 'cancelled'], 'preparing' => ['ready', 'cancelled'], 'ready' => ['completed', 'cancelled'], 'completed' => [], 'cancelled' => []])
                    @if ($nextStatuses[$order->status])
                        <div class="status-actions">@foreach ($nextStatuses[$order->status] as $status)@can('updateStatus', [$order, $status])
                            <form method="POST" action="{{ route('orders.status', $order) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $status }}"><button @class(['status-action-button', 'status-action-primary' => $status !== 'cancelled', 'status-action-danger' => $status === 'cancelled'])>{{ $status === 'cancelled' ? __('Cancel order') : __('Mark :status', ['status' => $status]) }} <span aria-hidden="true">{{ $status === 'cancelled' ? '×' : '→' }}</span></button></form>
                        @endcan @endforeach</div>
                    @else
                        <p class="terminal-order-note">This order is {{ $order->status }}. Its history is kept with the restaurant.</p>
                    @endif
                </section>
            </div>
            <aside class="order-detail-aside">
                <section class="detail-card customer-detail-card" aria-labelledby="customer-detail-title"><p class="eyebrow">CUSTOMER</p><h2 id="customer-detail-title">{{ $order->customer->name }}</h2><div class="customer-detail-lines">@if ($order->customer->email)<a href="mailto:{{ $order->customer->email }}"><span aria-hidden="true">@</span>{{ $order->customer->email }}</a>@endif @if ($order->customer->phone)<a href="tel:{{ $order->customer->phone }}"><span aria-hidden="true">↗</span>{{ $order->customer->phone }}</a>@endif</div></section>
                <div class="detail-aside-note"><span>✳</span><p>Item prices are saved with the order, so this ticket keeps its original total.</p></div>
            </aside>
        </div>
    </section>
</x-app-layout>
