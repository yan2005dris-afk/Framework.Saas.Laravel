<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }} <span class="text-sm font-normal text-gray-500">— {{ $tenant->name }}</span>
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900">{{ __('Restaurant service') }}</h3>
                <p class="mt-1 text-sm text-gray-600">{{ __('Orders today: :today · Open orders: :open', ['today' => $ordersToday, 'open' => $openOrders]) }}</p>
                <p class="mt-1 text-sm text-gray-600">{{ __('Contacts: :count', ['count' => $contactsCount]) }}</p>
                <nav aria-label="{{ __('Restaurant actions') }}" class="mt-5 flex flex-wrap gap-3">
                    @can('viewAny', \App\Models\Order::class)
                        <a href="{{ route('orders.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                            {{ __('View orders') }}
                        </a>
                    @endcan
                    <a href="{{ route('contacts.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                        {{ __('View contacts') }}
                    </a>
                    @if (Auth::user()->hasRole(\App\Models\User::ROLE_OWNER))
                        <a href="{{ route('products.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                            {{ __('Manage menu') }}
                        </a>
                    @endif
                </nav>
            </div>

        </div>
    </div>
</x-app-layout>
