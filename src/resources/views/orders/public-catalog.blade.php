<x-guest-layout>
    <h1 class="text-xl font-semibold">{{ __('Menu for :tenant', ['tenant' => $tenant->name]) }}</h1>
    @if (session('status'))<div class="mt-4 rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="mt-4 rounded bg-red-100 p-3 text-red-800">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('orders.public.checkout') }}" class="mt-6 space-y-5" x-data="{ items: [{ productId: '', quantity: 1 }] }">
        @csrf
        <div class="space-y-3">
            @forelse ($products as $product)
                <p class="rounded border p-3">{{ $product->name }} — {{ $product->price }} ({{ __('Stock') }}: {{ $product->stock }})</p>
            @empty
                <p>{{ __('No products are available right now.') }}</p>
            @endforelse
            @if ($products->isNotEmpty())
                <template x-for="(item, index) in items" :key="index"><div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_6rem_auto]">
                    <select :name="`items[${index}][product_id]`" x-model="item.productId" required aria-label="{{ __('Product') }}" class="rounded border-gray-300"><option value="">{{ __('Select product') }}</option>@foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }} — {{ $product->price }}</option>@endforeach</select>
                    <input type="number" :name="`items[${index}][quantity]`" x-model="item.quantity" min="1" max="10000" required aria-label="{{ __('Quantity') }}" class="rounded border-gray-300">
                    <button type="button" x-show="items.length > 1" @click="items.splice(index, 1)" class="text-red-700 underline">{{ __('Remove') }}</button>
                </div></template>
                <button type="button" @click="items.push({ productId: '', quantity: 1 })" class="text-blue-700 underline">{{ __('Add another product') }}</button>
            @endif
            <x-input-error :messages="$errors->get('items')" class="mt-2"/>
        </div>
        <label class="block">{{ __('Name') }}<input name="customer_name" required maxlength="255" value="{{ old('customer_name') }}" class="mt-1 block w-full rounded border-gray-300"></label>
        <label class="block">{{ __('Email (optional if phone is provided)') }}<input type="email" name="customer_email" maxlength="255" value="{{ old('customer_email') }}" class="mt-1 block w-full rounded border-gray-300"></label>
        <label class="block">{{ __('Phone (optional if email is provided)') }}<input type="tel" name="customer_phone" maxlength="50" value="{{ old('customer_phone') }}" class="mt-1 block w-full rounded border-gray-300"></label>
        @if ($products->isNotEmpty())<x-primary-button>{{ __('Place order') }}</x-primary-button>@endif
    </form>
</x-guest-layout>