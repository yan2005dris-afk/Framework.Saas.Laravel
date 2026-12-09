@section('page-title', 'New order')
<x-app-layout>
    <section class="order-create-page" x-data="{ items: [{ productId: '', quantity: 1 }] }">
        <a class="back-link" href="{{ route('orders.index') }}" wire:navigate><span aria-hidden="true">←</span> All orders</a>
        <div class="operations-intro create-intro"><div><p class="eyebrow">THE PASS · NEW TICKET</p><h1>Start an order<span>.</span></h1><p>Add a customer and the items they asked for. Prices and stock are confirmed on save.</p></div></div>
        @if ($errors->any())<div class="operation-alert operation-error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('orders.store') }}" class="order-form-card">
            @csrf
            <section class="order-form-section" aria-labelledby="customer-section-title">
                <div class="form-section-heading"><span class="form-step">01</span><div><h2 id="customer-section-title">Who’s ordering?</h2><p>Choose a customer from this restaurant.</p></div></div>
                <div class="form-field customer-select-field"><span id="customer-label">Customer</span>
                    <div class="relative" x-data="customerPicker(@js(['searchUrl' => route('customers.search'), 'initial' => $selectedCustomer ? ['id' => $selectedCustomer->id, 'name' => $selectedCustomer->name, 'email' => $selectedCustomer->email] : null]))" @click.outside="close()">
                        <input type="hidden" name="customer_id" :value="selected ? selected.id : ''">
                        <input id="customer-search" x-ref="search" type="text" role="combobox" autocomplete="off"
                            aria-labelledby="customer-label"
                            aria-controls="customer-results" aria-autocomplete="list" aria-describedby="customer-help"
                            :aria-expanded="open ? 'true' : 'false'"
                            :aria-activedescendant="activeIndex !== null ? 'customer-option-' + activeIndex : null"
                            placeholder="Search by name, email or phone"
                            x-model="query"
                            @input.debounce.300ms="search()"
                            @focus="openIfNeeded()"
                            @keydown.arrow-down.prevent="move(1)"
                            @keydown.arrow-up.prevent="move(-1)"
                            @keydown.enter.prevent="chooseActive()"
                            @keydown.escape="close()">
                        <ul id="customer-results" role="listbox" x-show="open" x-cloak
                            class="absolute z-20 mt-1 max-h-60 w-full overflow-y-auto overscroll-contain rounded-lg border border-gray-200 bg-white py-1 shadow-theme-lg dark:border-gray-700 dark:bg-gray-800">
                            <li x-show="loading" class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400">Searching…</li>
                            <li x-show="!loading && results.length === 0" class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400">No customers found</li>
                            <template x-for="(customer, index) in results" :key="customer.id">
                                <li :id="'customer-option-' + index" role="option" :aria-selected="activeIndex === index"
                                    @mousedown.prevent="choose(index)" @mouseenter="activeIndex = index"
                                    class="cursor-pointer px-3 py-2 text-sm text-gray-700 dark:text-gray-300"
                                    :class="activeIndex === index ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400' : ''">
                                    <span class="block font-medium" x-text="customer.name"></span>
                                    <span class="block text-xs text-gray-500 dark:text-gray-400" x-text="customer.email || customer.phone || ''"></span>
                                </li>
                            </template>
                        </ul>
                        <p x-show="selected" x-cloak class="mt-1.5 flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            <span>Selected:</span>
                            <strong class="text-gray-700 dark:text-gray-300" x-text="selected ? selected.name : ''"></strong>
                            <button type="button" class="text-brand-500 underline" @click="clear()">Change</button>
                        </p>
                    </div>
                    <small id="customer-help">Customer information stays connected to the order history.</small>
                    <x-input-error :messages="$errors->get('customer_id')" />
                </div>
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
            <div class="order-form-footer"><p><span aria-hidden="true">✳</span> Inventory is reserved when this order is created.</p><div><a href="{{ route('orders.index') }}" class="form-cancel-link" wire:navigate>Cancel</a><button class="checkout-submit form-save-button" type="submit">Create order <span aria-hidden="true">→</span></button></div></div>
        </form>
    </section>
</x-app-layout>
