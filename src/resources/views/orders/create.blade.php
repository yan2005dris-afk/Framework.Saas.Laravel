@section('page-title', 'New order')
<x-app-layout>
    <section class="order-create-page" x-data="{ items: [{ productId: '', quantity: 1 }] }">
        <a class="back-link" href="{{ route('orders.index') }}"><span aria-hidden="true">←</span> All orders</a>
        <div class="operations-intro create-intro"><div><p class="eyebrow">THE PASS · NEW TICKET</p><h1>Start an order<span>.</span></h1><p>Add a customer and the items they asked for. Prices and stock are confirmed on save.</p></div></div>
        @if ($errors->any())<div class="operation-alert operation-error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('orders.store') }}" class="order-form-card">
            @csrf
            <section class="order-form-section" aria-labelledby="customer-section-title">
                <div class="form-section-heading"><span class="form-step">01</span><div><h2 id="customer-section-title">Who’s ordering?</h2><p>Choose a customer from this restaurant.</p></div></div>
                <label class="form-field customer-select-field"><span>Customer</span><select id="customer_id" name="customer_id" required aria-describedby="customer-help"><option value="">Select a customer</option>@foreach ($customers as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}{{ $customer->email ? ' · '.$customer->email : '' }}</option>@endforeach</select><small id="customer-help">Customer information stays connected to the order history.</small><x-input-error :messages="$errors->get('customer_id')" /></label>
            </section>
            <section class="order-form-section order-items-section" aria-labelledby="items-section-title">
                <div class="form-section-heading"><span class="form-step">02</span><div><h2 id="items-section-title">What’s on the ticket?</h2><p>Pick menu items and quantities. The server calculates the total.</p></div></div>
                <div class="staff-order-lines">
                    <div class="order-line-labels" aria-hidden="true"><span>Menu item</span><span>Quantity</span><span></span></div>
                    <template x-for="(item, index) in items" :key="index"><div class="staff-order-line">
                        <label class="form-field"><span class="sr-only">Menu item <b x-text="index + 1"></b></span><select :name="`items[${index}][product_id]`" x-model="item.productId" required :aria-label="`Menu item ${index + 1}`"><option value="">Choose a menu item</option>@foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }} — ${{ number_format((float) $product->price, 2) }} · {{ $product->stock }} in stock</option>@endforeach</select></label>
                        <label class="form-field"><span class="sr-only">Quantity</span><input type="number" :name="`items[${index}][quantity]`" x-model="item.quantity" min="1" max="10000" required :aria-label="`Quantity for item ${index + 1}`"></label>
                        <button type="button" class="remove-line-button" x-show="items.length > 1" @click="items.splice(index, 1)" :aria-label="`Remove item ${index + 1}`">×</button>
                    </div></template>
                    <x-input-error :messages="$errors->get('items')" />
                    <x-input-error :messages="$errors->get('items.*.product_id')" />
                    <x-input-error :messages="$errors->get('items.*.quantity')" />
                    <button type="button" class="add-order-item" @click="if (items.length < 50) items.push({ productId: '', quantity: 1 })"><span>＋</span> Add another item</button>
                </div>
            </section>
            <div class="order-form-footer"><p><span aria-hidden="true">✳</span> Inventory is reserved when this order is created.</p><div><a href="{{ route('orders.index') }}" class="form-cancel-link">Cancel</a><button class="checkout-submit form-save-button" type="submit">Create order <span aria-hidden="true">→</span></button></div></div>
        </form>
    </section>
</x-app-layout>
