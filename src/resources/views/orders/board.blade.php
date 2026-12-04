<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $board === 'kitchen' ? __('Kitchen orders') : __('Cashier orders') }}</h2>
            <a class="text-blue-700 underline" href="{{ route('orders.index') }}">{{ __('All orders') }}</a>
        </div>
    </x-slot>
    <div class="py-8"><div class="mx-auto max-w-7xl space-y-4 sm:px-6 lg:px-8">
        @if (session('status'))<div class="rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>@endif
        @forelse ($orders as $order)
            <article class="rounded bg-white p-5 shadow">
                <div class="flex flex-wrap justify-between gap-3"><h3 class="font-semibold">{{ __('Order') }} #{{ $order->id }} — {{ $order->customer->name }}</h3><span>{{ ucfirst($order->status) }} · {{ $order->total }}</span></div>
                <ul class="mt-3 list-disc ps-5">@foreach ($order->items as $item)<li>{{ $item->quantity }} × {{ $item->product->name }}</li>@endforeach</ul>
                @php
                    $actions = $board === 'kitchen'
                        ? match ($order->status) { 'pending' => ['preparing'], 'preparing' => ['ready'], default => [] }
                        : match ($order->status) { 'pending' => ['preparing', 'cancelled'], 'preparing' => ['ready', 'cancelled'], 'ready' => ['completed', 'cancelled'], default => [] };
                @endphp
                @if ($actions)<div class="mt-4 flex flex-wrap gap-3">@foreach ($actions as $status)<form method="POST" action="{{ route('orders.status', $order) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $status }}"><x-secondary-button>{{ $status === 'cancelled' ? __('Cancel order') : __('Set status to :status', ['status' => $status]) }}</x-secondary-button></form>@endforeach</div>@endif
            </article>
        @empty
            <p class="rounded bg-white p-5 text-gray-600 shadow">{{ __('No active orders.') }}</p>
        @endforelse
        {{ $orders->links() }}
    </div></div>
</x-app-layout>
