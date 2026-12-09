@section('page-title', $board === 'kitchen' ? 'Kitchen board' : 'Cashier board')
<x-app-layout>
    @php
        $lanes = [
            'pending' => ['title' => 'New tickets', 'hint' => 'Just came in', 'orders' => $orders->getCollection()->where('status', 'pending'), 'accent' => 'lane-coral'],
            'preparing' => ['title' => 'In progress', 'hint' => 'Being prepared', 'orders' => $orders->getCollection()->where('status', 'preparing'), 'accent' => 'lane-lime'],
            'ready' => ['title' => 'Ready to go', 'hint' => $board === 'kitchen' ? 'Hand off to the pass' : 'Ready for collection', 'orders' => $orders->getCollection()->where('status', 'ready'), 'accent' => 'lane-ink'],
        ];
    @endphp
    <section class="board-page">
        <div class="operations-intro board-intro"><div><p class="eyebrow">THE PASS · LIVE WORKFLOW</p><h1>{{ $board === 'kitchen' ? 'Kitchen board' : 'Cashier board' }}<span>.</span></h1><p>{{ $board === 'kitchen' ? 'Keep every ticket moving from prep to the pass.' : 'A clear handoff from new order to completed.' }}</p></div><a href="{{ route('orders.index') }}" class="board-all-link" wire:navigate>All orders <span aria-hidden="true">↗</span></a></div>
        @if (session('status'))<div class="operation-alert operation-success" role="status"><span aria-hidden="true">✓</span>{{ session('status') }}</div>@endif
        <div class="board-summary"><span class="board-live-dot"></span><strong>{{ $orders->total() }}</strong><span>active {{ \Illuminate\Support\Str::plural('ticket', $orders->total()) }}</span><span class="board-summary-divider"></span><span>{{ ucfirst($board) }} view</span></div>
        <div class="order-lanes">
            @foreach ($lanes as $status => $lane)
                <section class="order-lane {{ $lane['accent'] }}" aria-labelledby="lane-{{ $status }}">
                    <header class="lane-heading"><div><span class="lane-status-mark"></span><h2 id="lane-{{ $status }}">{{ $lane['title'] }}</h2><span class="lane-count">{{ $lane['orders']->count() }}</span></div><p>{{ $lane['hint'] }}</p></header>
                    <div class="lane-orders">
                        @forelse ($lane['orders'] as $order)
                            <article class="ticket-card">
                                <div class="ticket-card-top"><a href="{{ route('orders.show', $order) }}" class="ticket-number" wire:navigate>#{{ $order->id }}</a><time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->format('H:i') }}</time></div>
                                <h3>{{ $order->customer->name }}</h3>
                                <ul class="ticket-items">@foreach ($order->items as $item)<li><span>{{ $item->quantity }} ×</span>{{ $item->product->name }}</li>@endforeach</ul>
                                <div class="ticket-card-bottom"><strong>${{ number_format((float) $order->total, 2) }}</strong><a href="{{ route('orders.show', $order) }}" wire:navigate>Details <span aria-hidden="true">→</span></a></div>
                                @php
                                    $actions = $board === 'kitchen'
                                        ? match ($order->status) { 'pending' => ['preparing'], 'preparing' => ['ready'], default => [] }
                                        : match ($order->status) { 'pending' => ['preparing', 'cancelled'], 'preparing' => ['ready', 'cancelled'], 'ready' => ['completed', 'cancelled'], default => [] };
                                @endphp
                                @if ($actions)<div class="ticket-actions">@foreach ($actions as $nextStatus)@can('updateStatus', [$order, $nextStatus])<form method="POST" action="{{ route('orders.status', $order) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $nextStatus }}"><button @class(['ticket-action-button', 'ticket-action-danger' => $nextStatus === 'cancelled'])>{{ $nextStatus === 'cancelled' ? __('Cancel') : __('Move to :status', ['status' => $nextStatus]) }} <span aria-hidden="true">{{ $nextStatus === 'cancelled' ? '×' : '→' }}</span></button></form>@endcan @endforeach</div>@endif
                            </article>
                        @empty
                            <div class="lane-empty"><span aria-hidden="true">✳</span><p>No tickets here</p></div>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
        <div class="orders-pagination board-pagination">{{ $orders->links() }}</div>
    </section>
</x-app-layout>
