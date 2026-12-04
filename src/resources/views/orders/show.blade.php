<x-app-layout>
    <x-slot name="header"><div class="flex items-center justify-between"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Order') }} #{{ $order->id }}</h2><a href="{{ route('orders.index') }}" class="text-blue-700 underline">{{ __('Back to orders') }}</a></div></x-slot>
    <div class="py-8"><div class="mx-auto max-w-5xl sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))<div class="rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="rounded bg-red-100 p-3 text-red-800">{{ $errors->first() }}</div>@endif
        <section class="rounded bg-white p-6 shadow"><p><strong>{{ __('Customer') }}:</strong> {{ $order->customer->name }}</p><p><strong>{{ __('Status') }}:</strong> {{ ucfirst($order->status) }}</p><p><strong>{{ __('Total') }}:</strong> {{ $order->total }}</p><p><strong>{{ __('Created') }}:</strong> {{ $order->created_at->format('Y-m-d H:i') }}</p>
            @php($nextStatuses = ['pending' => ['preparing', 'cancelled'], 'preparing' => ['ready', 'cancelled'], 'ready' => ['completed', 'cancelled'], 'completed' => [], 'cancelled' => []])
            @if ($nextStatuses[$order->status])<div class="mt-4 flex flex-wrap gap-3">@foreach ($nextStatuses[$order->status] as $status)@can('updateStatus', [$order, $status])<form method="POST" action="{{ route('orders.status', $order) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $status }}"><x-secondary-button>{{ $status === 'cancelled' ? __('Cancel order') : __('Set status to :status', ['status' => $status]) }}</x-secondary-button></form>@endcan @endforeach</div>@endif
        </section>
        <section class="overflow-hidden rounded bg-white shadow"><table class="w-full text-left"><thead><tr class="border-b"><th class="p-3">{{ __('Product') }}</th><th class="p-3">{{ __('Quantity') }}</th><th class="p-3">{{ __('Unit price') }}</th><th class="p-3">{{ __('Subtotal') }}</th></tr></thead><tbody>@foreach ($order->items as $item)<tr class="border-b"><td class="p-3">{{ $item->product->name }}</td><td class="p-3">{{ $item->quantity }}</td><td class="p-3">{{ $item->unit_price }}</td><td class="p-3">{{ $item->subtotal }}</td></tr>@endforeach</tbody></table></section>
    </div></div>
</x-app-layout>
