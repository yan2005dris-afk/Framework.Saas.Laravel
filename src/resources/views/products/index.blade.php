<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Products') }} — {{ $tenant->name }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))<div class="rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>@endif
            <div class="rounded bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold">{{ __('Add product') }}</h3>
                <form method="POST" action="{{ route('products.store') }}" class="grid gap-4 md:grid-cols-2">
                    @csrf
                    <div><x-input-label for="name" :value="__('Name')"/><x-text-input id="name" name="name" class="mt-1 block w-full" required maxlength="255" :value="old('name')"/><x-input-error :messages="$errors->get('name')" class="mt-2"/></div>
                    <div><x-input-label for="price" :value="__('Price')"/><x-text-input id="price" name="price" type="number" min="0" step="0.01" class="mt-1 block w-full" required :value="old('price')"/><x-input-error :messages="$errors->get('price')" class="mt-2"/></div>
                    <div><x-input-label for="stock" :value="__('Stock')"/><x-text-input id="stock" name="stock" type="number" min="0" step="1" class="mt-1 block w-full" required :value="old('stock', 0)"/><x-input-error :messages="$errors->get('stock')" class="mt-2"/></div>
                    <div><x-input-label for="description" :value="__('Description')"/><textarea id="description" name="description" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('description') }}</textarea></div>
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" checked>{{ __('Active') }}</label>
                    <div><x-primary-button>{{ __('Save') }}</x-primary-button></div>
                </form>
            </div>

            <div class="rounded bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold">{{ __('Catalog') }}</h3>
                <div class="space-y-4">
                    @forelse ($products as $product)
                        <form method="POST" action="{{ route('products.update', $product) }}" class="grid gap-3 border-b pb-4 md:grid-cols-6">
                            @csrf @method('PATCH')
                            <input name="name" aria-label="{{ __('Name') }}" value="{{ $product->name }}" required maxlength="255" class="rounded border-gray-300">
                            <input name="price" aria-label="{{ __('Price') }}" type="number" min="0" step="0.01" value="{{ $product->price }}" required class="rounded border-gray-300">
                            <input name="stock" aria-label="{{ __('Stock') }}" type="number" min="0" step="1" value="{{ $product->stock }}" required class="rounded border-gray-300">
                            <input name="description" value="{{ $product->description }}" class="rounded border-gray-300" placeholder="{{ __('Description') }}">
                            <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($product->is_active)>{{ __('Active') }}</label>
                            <x-primary-button>{{ __('Update') }}</x-primary-button>
                        </form>
                    @empty
                        <p class="text-gray-600">{{ __('No products yet.') }}</p>
                    @endforelse
                </div>
                <div class="mt-4">{{ $products->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
