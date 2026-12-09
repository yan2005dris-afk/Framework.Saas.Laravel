@section('page-title', 'Overview')
<x-app-layout>
    <div class="mx-auto max-w-[1180px]" aria-labelledby="dashboard-title">
        {{-- Cabecera --}}
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-medium tracking-[0.14em] text-gray-400 uppercase">{{ now()->translatedFormat('l, d F Y') }}</p>
                <h1 id="dashboard-title" class="mt-1 text-2xl font-semibold text-gray-800 md:text-3xl dark:text-white/90">
                    Good service starts here<span class="text-brand-500">.</span>
                </h1>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">A clear view of what’s happening at {{ $tenant->name }} today.</p>
            </div>
            <a href="{{ route('orders.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                <x-icon name="plus" class="size-4" />
                View orders
            </a>
        </div>

        {{-- KPIs --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 lg:grid-cols-3" aria-label="Today's restaurant activity">
            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs md:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex size-12 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400">
                    <x-icon name="orders" />
                </div>
                <div class="mt-5 flex items-end justify-between gap-3">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Orders today</p>
                        <p class="mt-1 text-3xl font-semibold text-gray-800 dark:text-white/90">{{ number_format($ordersToday) }}</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-2.5 py-1 text-xs font-medium text-success-700 dark:bg-success-500/15 dark:text-success-500">
                        <span class="size-1.5 rounded-full bg-success-500"></span>
                        Since midnight
                    </span>
                </div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs md:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex size-12 items-center justify-center rounded-xl bg-warning-50 text-warning-500 dark:bg-warning-500/15">
                    <x-icon name="clock" />
                </div>
                <div class="mt-5 flex items-end justify-between gap-3">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">In progress</p>
                        <p class="mt-1 text-3xl font-semibold text-gray-800 dark:text-white/90">{{ number_format($openOrders) }}</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-warning-50 px-2.5 py-1 text-xs font-medium text-warning-700 dark:bg-warning-500/15 dark:text-warning-500">
                        <span class="size-1.5 rounded-full bg-warning-500"></span>
                        Needs attention
                    </span>
                </div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs sm:col-span-2 md:p-6 lg:col-span-1 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex size-12 items-center justify-center rounded-xl bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-300">
                    <x-icon name="utensils" />
                </div>
                <div class="mt-5">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Your workspace</p>
                    <p class="mt-1 flex items-center gap-2 text-2xl font-semibold text-gray-800 dark:text-white/90">
                        <span class="relative flex size-2">
                            <span class="absolute inline-flex size-full animate-ping rounded-full bg-success-500 opacity-60"></span>
                            <span class="relative inline-flex size-2 rounded-full bg-success-500"></span>
                        </span>
                        Operations
                    </p>
                    <p class="mt-2 text-xs text-gray-400">Orders, menu and team in one place</p>
                </div>
            </article>
        </div>

        {{-- Pedidos recientes --}}
        <section class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]"
            aria-labelledby="recent-orders-title">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-4 sm:px-6 dark:border-gray-800">
                <div>
                    <p class="text-xs font-medium tracking-[0.14em] text-gray-400 uppercase">The pass</p>
                    <h2 id="recent-orders-title" class="mt-1 text-lg font-semibold text-gray-800 dark:text-white/90">Recent orders</h2>
                </div>
                <a href="{{ route('orders.index') }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-brand-500 transition hover:text-brand-600">
                    All orders <x-icon name="arrow-up-right" class="size-4" />
                </a>
            </div>

            @if ($recentOrders->isEmpty())
                <div class="flex flex-col items-center px-6 py-12 text-center">
                    <span class="grid size-14 place-items-center rounded-full bg-gray-100 text-gray-400 dark:bg-white/5">
                        <x-icon name="orders" class="size-7" />
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-gray-800 dark:text-white/90">It’s quiet for now</h3>
                    <p class="mt-1 max-w-xs text-sm text-gray-500 dark:text-gray-400">New orders will show up here as soon as guests place them.</p>
                    @can('viewAny', \App\Models\Order::class)
                        <a href="{{ route('orders.index') }}" class="mt-4 inline-flex items-center gap-1 text-sm font-medium text-brand-500 hover:text-brand-600">
                            Go to orders <x-icon name="arrow-right" class="size-4" />
                        </a>
                    @endcan
                </div>
            @else
                <div class="max-w-full overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left">
                        <thead>
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <th scope="col" class="px-5 py-3 text-xs font-medium text-gray-500 uppercase sm:px-6">Order</th>
                                <th scope="col" class="px-5 py-3 text-xs font-medium text-gray-500 uppercase">Customer</th>
                                <th scope="col" class="px-5 py-3 text-xs font-medium text-gray-500 uppercase">Placed</th>
                                <th scope="col" class="px-5 py-3 text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th scope="col" class="px-5 py-3 sm:px-6"><span class="sr-only">Open order</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($recentOrders as $order)
                                @php($statusClasses = match ($order->status) {
                                    'pending' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500',
                                    'preparing' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400',
                                    'ready' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500',
                                    'completed' => 'bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-gray-300',
                                    'cancelled' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-500',
                                    default => 'bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-gray-300',
                                })
                                <tr class="transition hover:bg-gray-50 dark:hover:bg-white/[0.02]">
                                    <td class="px-5 py-3.5 sm:px-6">
                                        <a class="text-sm font-semibold text-gray-800 hover:text-brand-500 dark:text-white/90" href="{{ route('orders.show', $order) }}">#{{ $order->id }}</a>
                                    </td>
                                    <td class="px-5 py-3.5 text-sm font-medium text-gray-700 dark:text-gray-300">{{ $order->customer?->name ?? 'Guest' }}</td>
                                    <td class="px-5 py-3.5 text-sm text-gray-500 tabular-nums dark:text-gray-400">{{ $order->created_at->format('H:i') }}</td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClasses }}">{{ ucfirst($order->status) }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right sm:px-6">
                                        <a href="{{ route('orders.show', $order) }}"
                                            class="inline-flex size-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/5 dark:hover:text-white"
                                            aria-label="Open order #{{ $order->id }}">
                                            <x-icon name="arrow-right" class="size-4" />
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Atajos --}}
        <div class="mt-4 grid grid-cols-1 gap-4 md:mt-6 sm:grid-cols-2 lg:grid-cols-3">
            @can('viewCashierBoard', \App\Models\Order::class)
                <a href="{{ route('orders.cashier') }}"
                    class="group flex items-center gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs transition hover:border-brand-300 hover:shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400">
                        <x-icon name="orders" />
                    </span>
                    <span class="min-w-0">
                        <strong class="block text-sm font-semibold text-gray-800 dark:text-white/90">Cashier board</strong>
                        <small class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">Review and move orders along</small>
                    </span>
                    <x-icon name="arrow-right" class="ms-auto size-4 shrink-0 text-gray-300 transition group-hover:text-brand-500" />
                </a>
            @endcan
            @can('viewKitchenBoard', \App\Models\Order::class)
                <a href="{{ route('orders.kitchen') }}"
                    class="group flex items-center gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs transition hover:border-brand-300 hover:shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500">
                        <x-icon name="utensils" />
                    </span>
                    <span class="min-w-0">
                        <strong class="block text-sm font-semibold text-gray-800 dark:text-white/90">Kitchen board</strong>
                        <small class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">Keep every ticket moving</small>
                    </span>
                    <x-icon name="arrow-right" class="ms-auto size-4 shrink-0 text-gray-300 transition group-hover:text-brand-500" />
                </a>
            @endcan
            @if (Auth::user()->hasRole(\App\Models\User::ROLE_OWNER))
                <a href="{{ route('products.index') }}"
                    class="group flex items-center gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs transition hover:border-brand-300 hover:shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-300">
                        <x-icon name="box" />
                    </span>
                    <span class="min-w-0">
                        <strong class="block text-sm font-semibold text-gray-800 dark:text-white/90">Update your menu</strong>
                        <small class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">Manage dishes and availability</small>
                    </span>
                    <x-icon name="arrow-right" class="ms-auto size-4 shrink-0 text-gray-300 transition group-hover:text-brand-500" />
                </a>
            @endif
        </div>
    </div>
</x-app-layout>
