@section('page-title', 'Menu & products')
<x-app-layout>
    <section class="management-page">
        <div class="operations-intro"><div><p class="eyebrow">YOUR RESTAURANT · MENU</p><h1>Menu & products<span>.</span></h1><p>Keep the menu current and the kitchen in sync.</p></div><a href="#add-product" class="button-primary"><span class="button-plus">＋</span> Add menu item</a></div>
        @if (session('status'))<div class="operation-alert operation-success" role="status"><span aria-hidden="true">✓</span>{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="operation-alert operation-error" role="alert">{{ $errors->first() }}</div>@endif

        <div class="management-layout">
            <section class="management-list-card" aria-labelledby="catalog-title">
                <div class="management-list-heading"><div><p class="eyebrow">THE LINEUP</p><h2 id="catalog-title">Catalog</h2></div><span class="result-count">{{ $products->total() }} items</span></div>
                @forelse ($products as $product)
                    <form method="POST" action="{{ route('products.update', $product) }}" class="product-editor">
                        @csrf @method('PATCH')
                        <div class="product-editor-symbol" aria-hidden="true">✳</div>
                        <div class="product-editor-main"><div class="product-editor-top"><strong>{{ $product->name }}</strong><span @class(['catalog-state', 'catalog-state-live' => $product->is_active, 'catalog-state-paused' => ! $product->is_active])>{{ $product->is_active ? 'On menu' : 'Hidden' }}</span></div><p>{{ $product->description ?: 'No description added yet.' }}</p><div class="product-inline-fields"><label><span>Item name</span><input name="name" value="{{ $product->name }}" required maxlength="255" aria-label="Name for {{ $product->name }}"></label><label><span>Price</span><div class="price-input"><span>$</span><input name="price" type="number" min="0" step="0.01" value="{{ $product->price }}" required aria-label="Price for {{ $product->name }}"></div></label><label><span>Stock</span><input name="stock" type="number" min="0" step="1" value="{{ $product->stock }}" required aria-label="Stock for {{ $product->name }}"></label><label class="product-description-field"><span>Description</span><input name="description" value="{{ $product->description }}" aria-label="Description for {{ $product->name }}"></label></div></div>
                        <div class="product-editor-actions"><label class="catalog-toggle"><input type="checkbox" name="is_active" value="1" @checked($product->is_active)><span>Show on menu</span></label><button type="submit" class="small-save-button">Save changes</button></div>
                    </form>
                @empty
                    <div class="management-empty"><span aria-hidden="true">✳</span><h3>Your menu starts here</h3><p>Add the first item guests can order from this restaurant.</p><a href="#add-product" class="text-link">Add a menu item <span aria-hidden="true">→</span></a></div>
                @endforelse
                @if ($products->hasPages())<div class="orders-pagination">{{ $products->links() }}</div>@endif
            </section>

            <aside class="add-product-card" id="add-product" aria-labelledby="add-product-title">
                <p class="eyebrow">GROW THE MENU</p><h2 id="add-product-title">Add a menu item</h2><p class="add-product-intro">Add the essentials now. You can adjust the details any time.</p>
                <form method="POST" action="{{ route('products.store') }}" class="management-form">
                    @csrf
                    <label class="form-field"><span>Name</span><input name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="off" placeholder="e.g. House special"><x-input-error :messages="$errors->get('name')" /></label>
                    <div class="management-form-row"><label class="form-field"><span>Price</span><div class="price-input"><span>$</span><input name="price" type="number" min="0" step="0.01" value="{{ old('price') }}" required placeholder="0.00"></div><x-input-error :messages="$errors->get('price')" /></label><label class="form-field"><span>Starting stock</span><input name="stock" type="number" min="0" step="1" value="{{ old('stock', 0) }}" required><x-input-error :messages="$errors->get('stock')" /></label></div>
                    <label class="form-field"><span>Description <small>(optional)</small></span><textarea name="description" rows="3" placeholder="A short description for your team">{{ old('description') }}</textarea><x-input-error :messages="$errors->get('description')" /></label>
                    <label class="new-product-active"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))><span><strong>Available on menu</strong><small>Guests can order this item while it’s active.</small></span></label>
                    <button type="submit" class="checkout-submit">Add to menu <span aria-hidden="true">→</span></button>
                </form>
            </aside>
        </div>
    </section>
</x-app-layout>
