<x-guest-layout>
    <section class="public-menu" aria-labelledby="menu-title" x-data="{ items: [{ productId: '', quantity: 1 }] }">
        <div class="menu-heading">
            <div><p class="eyebrow">{{ $tenant->name }} · THE MENU</p><h1 id="menu-title">A good thing<br>is cooking<span>.</span></h1><p>Choose what you’re craving. We’ll take it from here.</p></div>
            <span class="menu-stamp" aria-hidden="true">MADE<br>FRESH<br><b>✳</b></span>
        </div>

        @if (session('status'))<div class="menu-alert menu-alert-success" role="status"><span aria-hidden="true">✓</span> {{ session('status') }}</div>@endif
        @if ($errors->any())<div class="menu-alert menu-alert-error" role="alert">{{ $errors->first() }}</div>@endif

        <div class="menu-layout">
            <div class="menu-list-section">
                <div class="menu-section-heading"><h2>On the menu</h2><span>{{ $products->count() }} {{ \Illuminate\Support\Str::plural('item', $products->count()) }}</span></div>
                @if ($products->isEmpty())
                    <div class="menu-empty"><span aria-hidden="true">✳</span><h3>The menu is taking a breather</h3><p>There are no available items right now. Please check back a little later.</p></div>
                @else
                    <div class="public-product-list">
                        @foreach ($products as $product)
                            <article class="public-product-card">
                                <span class="product-index">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <div class="product-color-block" aria-hidden="true">✳</div>
                                <div class="public-product-info"><h3>{{ $product->name }}</h3><p>Prepared fresh for your order</p></div>
                                <strong class="public-product-price">${{ number_format((float) $product->price, 2) }}</strong>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('orders.public.checkout') }}" class="checkout-card">
                @csrf
                <div class="checkout-heading"><p class="eyebrow">YOUR ORDER</p><h2>Make it yours</h2></div>
                @if ($products->isNotEmpty())
                    <div class="checkout-items">
                        <template x-for="(item, index) in items" :key="index">
                            <div class="checkout-item-row">
                                <label class="checkout-field product-select-field"><span x-text="`Item ${String(index + 1).padStart(2, '0')}`"></span>
                                    <select :name="`items[${index}][product_id]`" x-model="item.productId" required aria-label="{{ __('Product') }}">
                                        <option value="">Choose a menu item</option>
                                        @foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }} — ${{ number_format((float) $product->price, 2) }}</option>@endforeach
                                    </select>
                                </label>
                                <label class="checkout-field quantity-field"><span>Qty</span><input type="number" :name="`items[${index}][quantity]`" x-model="item.quantity" min="1" max="10000" required aria-label="{{ __('Quantity') }}"></label>
                                <button type="button" class="remove-order-item" x-show="items.length > 1" @click="items.splice(index, 1)" aria-label="{{ __('Remove item') }}">×</button>
                            </div>
                        </template>
                        <x-input-error :messages="$errors->get('items')" class="checkout-error" />
                        <button type="button" class="add-order-item" @click="if (items.length < 50) items.push({ productId: '', quantity: 1 })"><span>＋</span> Add another item</button>
                    </div>
                    <div class="checkout-divider"></div>
                    <div class="checkout-customer-fields">
                        <p class="checkout-subhead">YOUR DETAILS</p>
                        <label class="checkout-field"><span>Name</span><input name="customer_name" required maxlength="255" autocomplete="name" value="{{ old('customer_name') }}" placeholder="Your name"></label>
                        <label class="checkout-field"><span>Email</span><input type="email" name="customer_email" maxlength="255" autocomplete="email" value="{{ old('customer_email') }}" placeholder="you@example.com"></label>
                        <label class="checkout-field"><span>Phone</span><input type="tel" name="customer_phone" maxlength="50" autocomplete="tel" value="{{ old('customer_phone') }}" placeholder="Your phone number"></label>
                        <p class="checkout-hint">Add an email or phone number so we can identify your order.</p>
                    </div>
                    <button class="checkout-submit" type="submit">Place order <span aria-hidden="true">→</span></button>
                    <p class="checkout-server-note">Your total is confirmed by the restaurant when your order is received.</p>
                @else
                    <p class="checkout-unavailable">Online ordering will be available when the menu is back.</p>
                @endif
            </form>
        </div>
    </section>
</x-guest-layout>
