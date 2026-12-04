<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('New order') }}</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('orders.store') }}" class="space-y-6 rounded bg-white p-6 shadow" x-data="{ items: [{ productId: '', quantity: 1 }] }">
            @csrf
            <div><x-input-label for="customer_id" :value="__('Customer')"/><select id="customer_id" name="customer_id" required class="mt-1 block w-full rounded border-gray-300"><option value="">{{ __('Select customer') }}</option>@foreach ($customers as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}</option>@endforeach</select><x-input-error :messages="$errors->get('customer_id')" class="mt-2"/></div>
            <div class="space-y-3">
                <template x-for="(item, index) in items" :key="index"><div class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_9rem_auto]">
                    <select :name="`items[${index}][product_id]`" x-model="item.productId" required aria-label="{{ __('Product') }}" class="rounded border-gray-300"><option value="">{{ __('Select product') }}</option>@foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }} — {{ $product->price }} ({{ __('Stock') }}: {{ $product->stock }})</option>@endforeach</select>
                    <input type="number" :name="`items[${index}][quantity]`" x-model="item.quantity" min="1" max="10000" required class="rounded border-gray-300" aria-label="{{ __('Quantity') }}">
                    <button type="button" x-show="items.length > 1" @click="items.splice(index, 1)" class="text-red-700 underline">{{ __('Remove') }}</button>
                </div></template>
                <x-input-error :messages="$errors->get('items')" class="mt-2"/><x-input-error :messages="$errors->get('items.*.product_id')" class="mt-2"/><x-input-error :messages="$errors->get('items.*.quantity')" class="mt-2"/>
                <button type="button" @click="items.push({ productId: '', quantity: 1 })" class="text-blue-700 underline">{{ __('Add another product') }}</button>
            </div>
            <div class="flex gap-3"><x-primary-button>{{ __('Create order') }}</x-primary-button><a href="{{ route('orders.index') }}" class="py-2 text-gray-700 underline">{{ __('Cancel') }}</a></div>
        </form>
    </div></div>
</x-app-layout>
