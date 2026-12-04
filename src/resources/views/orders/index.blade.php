<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Orders') }}</h2><nav class="flex gap-4"><a class="text-blue-700 underline" href="{{ route('orders.create') }}">{{ __('New order') }}</a>@can('viewCashierBoard', \App\Models\Order::class)<a class="text-blue-700 underline" href="{{ route('orders.cashier') }}">{{ __('Cashier') }}</a>@endcan @can('viewKitchenBoard', \App\Models\Order::class)<a class="text-blue-700 underline" href="{{ route('orders.kitchen') }}">{{ __('Kitchen') }}</a>@endcan</nav></div>
    </x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))<div class="rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>@endif
        <form method="GET" class="flex flex-wrap items-end gap-3 rounded bg-white p-4 shadow">
            <label>{{ __('Status') }}<select name="status" class="ms-2 rounded border-gray-300"><option value="">{{ __('All') }}</option>@foreach (\App\Models\Order::STATUSES as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
            <label>{{ __('From') }}<input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="ms-2 rounded border-gray-300"></label>
            <label>{{ __('To') }}<input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="ms-2 rounded border-gray-300"></label>
            <x-primary-button>{{ __('Filter') }}</x-primary-button>
        </form>
        <div class="overflow-hidden rounded bg-white shadow"><table class="w-full text-left"><thead><tr class="border-b"><th class="p-3">#</th><th class="p-3">{{ __('Customer') }}</th><th class="p-3">{{ __('Status') }}</th><th class="p-3">{{ __('Total') }}</th><th class="p-3">{{ __('Created') }}</th></tr></thead><tbody>
            @forelse ($orders as $order)<tr class="border-b"><td class="p-3"><a class="text-blue-700 underline" href="{{ route('orders.show', $order) }}">{{ $order->id }}</a></td><td class="p-3">{{ $order->customer->name }}</td><td class="p-3">{{ ucfirst($order->status) }}</td><td class="p-3">{{ $order->total }}</td><td class="p-3">{{ $order->created_at->format('Y-m-d H:i') }}</td></tr>@empty<tr><td colspan="5" class="p-4 text-gray-600">{{ __('No orders yet.') }}</td></tr>@endforelse
        </tbody></table></div>
        {{ $orders->links() }}
    </div></div>
</x-app-layout>
