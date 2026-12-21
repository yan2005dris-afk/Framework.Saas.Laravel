@section('page-title', 'Resumen')
<x-app-layout>
    <div class="mx-auto max-w-[1180px]" aria-labelledby="dashboard-title">
        {{-- Cabecera --}}
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 id="dashboard-title" class="text-2xl font-semibold text-gray-800 md:text-3xl dark:text-white/90">
                    Buen servicio empieza aquí<span class="text-brand-500">.</span>
                </h1>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    {{ now()->translatedFormat('l, d F') }} · una vista clara de lo que pasa hoy en {{ $tenant->name }}.
                </p>
            </div>
            <a href="{{ route('orders.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600" wire:navigate>
                <x-icon name="plus" class="size-4" />
                Ver pedidos
            </a>
        </div>

        {{-- KPIs --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 lg:grid-cols-3" aria-label="Actividad del restaurante hoy">
            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs md:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex size-12 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400">
                    <x-icon name="orders" />
                </div>
                <div class="mt-5 flex items-end justify-between gap-3">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Pedidos hoy</p>
                        <p class="mt-1 text-3xl font-semibold text-gray-800 dark:text-white/90">{{ number_format($ordersToday) }}</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-2.5 py-1 text-xs font-medium text-success-700 dark:bg-success-500/15 dark:text-success-500">
                        <span class="size-1.5 rounded-full bg-success-500"></span>
                        Desde medianoche
                    </span>
                </div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs md:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex size-12 items-center justify-center rounded-xl bg-warning-50 text-warning-500 dark:bg-warning-500/15">
                    <x-icon name="clock" />
                </div>
                <div class="mt-5 flex items-end justify-between gap-3">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">En curso</p>
                        <p class="mt-1 text-3xl font-semibold text-gray-800 dark:text-white/90">{{ number_format($openOrders) }}</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-warning-50 px-2.5 py-1 text-xs font-medium text-warning-700 dark:bg-warning-500/15 dark:text-warning-500">
                        <span class="size-1.5 rounded-full bg-warning-500"></span>
                        Requieren atención
                    </span>
                </div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs sm:col-span-2 md:p-6 lg:col-span-1 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex size-12 items-center justify-center rounded-xl bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-300">
                    <x-icon name="utensils" />
                </div>
                <div class="mt-5">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Tu espacio</p>
                    <p class="mt-1 flex items-center gap-2 text-2xl font-semibold text-gray-800 dark:text-white/90">
                        <span class="size-2 rounded-full bg-success-500"></span>
                        Operaciones
                    </p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Pedidos, menú y equipo en un solo lugar</p>
                </div>
            </article>
        </div>

        {{-- Pedidos recientes --}}
        <section class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]"
            aria-labelledby="recent-orders-title">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-4 sm:px-6 dark:border-gray-800">
                <h2 id="recent-orders-title" class="text-lg font-semibold text-gray-800 dark:text-white/90">Pedidos recientes</h2>
                <a href="{{ route('orders.index') }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-brand-500 transition hover:text-brand-600" wire:navigate>
                    Todos los pedidos <x-icon name="arrow-up-right" class="size-4" />
                </a>
            </div>

            @if ($recentOrders->isEmpty())
                <div class="flex flex-col items-center px-6 py-12 text-center">
                    <span class="grid size-14 place-items-center rounded-full bg-gray-100 text-gray-400 dark:bg-white/5">
                        <x-icon name="orders" class="size-7" />
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-gray-800 dark:text-white/90">Está tranquilo por ahora</h3>
                    <p class="mt-1 max-w-xs text-sm text-gray-500 dark:text-gray-400">Los nuevos pedidos aparecerán aquí en cuanto los clientes los hagan.</p>
                    @can('viewAny', \App\Models\Order::class)
                        <a href="{{ route('orders.index') }}" class="mt-4 inline-flex items-center gap-1 text-sm font-medium text-brand-500 hover:text-brand-600" wire:navigate>
                            Ir a pedidos <x-icon name="arrow-right" class="size-4" />
                        </a>
                    @endcan
                </div>
            @else
                <div class="max-w-full overflow-x-auto">
                    <table class="w-full min-w-0 text-left sm:min-w-[560px]">
                        <thead>
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <th scope="col" class="px-5 py-3 text-xs font-medium text-gray-500 uppercase sm:px-6">Pedido</th>
                                <th scope="col" class="px-5 py-3 text-xs font-medium text-gray-500 uppercase">Cliente</th>
                                <th scope="col" class="hidden px-5 py-3 text-xs font-medium text-gray-500 uppercase sm:table-cell">Hora</th>
                                <th scope="col" class="px-5 py-3 text-xs font-medium text-gray-500 uppercase">Estado</th>
                                <th scope="col" class="px-5 py-3 sm:px-6"><span class="sr-only">Abrir pedido</span></th>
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
                                        <a class="text-sm font-semibold text-gray-800 hover:text-brand-500 dark:text-white/90" href="{{ route('orders.show', $order) }}" wire:navigate>#{{ $order->id }}</a>
                                    </td>
                                    <td class="px-5 py-3.5 text-sm font-medium text-gray-700 dark:text-gray-300">{{ $order->customer?->name ?? 'Invitado' }}</td>
                                    <td class="hidden px-5 py-3.5 text-sm text-gray-500 tabular-nums sm:table-cell dark:text-gray-400">{{ $order->created_at->format('H:i') }}</td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClasses }}">{{ ucfirst($order->status) }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right sm:px-6">
                                        <a href="{{ route('orders.show', $order) }}"
                                            class="inline-flex size-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/5 dark:hover:text-white"
                                            aria-label="Abrir pedido #{{ $order->id }}" wire:navigate>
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
        <div class="mt-4 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs divide-y divide-gray-100 md:mt-6 dark:border-gray-800 dark:bg-white/[0.03] dark:divide-gray-800">
            @can('viewCashierBoard', \App\Models\Order::class)
                <a href="{{ route('orders.cashier') }}"
                    class="group flex items-center gap-4 px-5 py-4 transition hover:bg-gray-50 dark:hover:bg-white/[0.02]" wire:navigate>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400">
                        <x-icon name="orders" class="size-4.5" />
                    </span>
                    <span class="min-w-0">
                        <strong class="block text-sm font-semibold text-gray-800 dark:text-white/90">Caja</strong>
                        <small class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">Revisa y avanza los pedidos</small>
                    </span>
                    <x-icon name="arrow-right" class="ms-auto size-4 shrink-0 text-gray-300 transition group-hover:text-brand-500" />
                </a>
            @endcan
            @can('viewKitchenBoard', \App\Models\Order::class)
                <a href="{{ route('orders.kitchen') }}"
                    class="group flex items-center gap-4 px-5 py-4 transition hover:bg-gray-50 dark:hover:bg-white/[0.02]" wire:navigate>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500">
                        <x-icon name="utensils" class="size-4.5" />
                    </span>
                    <span class="min-w-0">
                        <strong class="block text-sm font-semibold text-gray-800 dark:text-white/90">Cocina</strong>
                        <small class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">Mantén cada ticket en movimiento</small>
                    </span>
                    <x-icon name="arrow-right" class="ms-auto size-4 shrink-0 text-gray-300 transition group-hover:text-brand-500" />
                </a>
            @endcan
            @if (Auth::user()->hasRole(\App\Models\User::ROLE_OWNER))
                <a href="{{ route('products.index') }}"
                    class="group flex items-center gap-4 px-5 py-4 transition hover:bg-gray-50 dark:hover:bg-white/[0.02]" wire:navigate>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-300">
                        <x-icon name="box" class="size-4.5" />
                    </span>
                    <span class="min-w-0">
                        <strong class="block text-sm font-semibold text-gray-800 dark:text-white/90">Actualiza tu menú</strong>
                        <small class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">Gestiona platos y disponibilidad</small>
                    </span>
                    <x-icon name="arrow-right" class="ms-auto size-4 shrink-0 text-gray-300 transition group-hover:text-brand-500" />
                </a>
            @endif
        </div>
    </div>
</x-app-layout>
