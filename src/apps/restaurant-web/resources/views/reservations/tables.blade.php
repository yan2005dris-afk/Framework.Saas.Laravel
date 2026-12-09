@section('page-title', 'Tables')
<x-app-layout>
    @php($firstInvalidField = collect(['code', 'capacity'])->first(fn ($field) => $errors->has($field)))
    <section class="management-page reservation-management-page">
        <div class="operations-intro">
            <div><p class="eyebrow">WORKSPACE · FLOOR PLAN</p><h1>Tables<span>.</span></h1><p>Add the tables guests can request for a reservation.</p></div>
            <a href="{{ route('reservations.public.create') }}" class="button-primary" wire:navigate>Preview booking page <span aria-hidden="true">↗</span></a>
        </div>

        @if (session('status'))<div class="operation-alert operation-success" role="status">{{ session('status') }}</div>@endif

        <div class="management-layout reservation-management-layout">
            <section class="management-list-card" aria-labelledby="table-list-title">
                <div class="management-list-heading"><div><p class="eyebrow">YOUR FLOOR PLAN</p><h2 id="table-list-title">Dining tables</h2></div><span class="result-count">{{ $tables->total() }} {{ \Illuminate\Support\Str::plural('table', $tables->total()) }}</span></div>
                @if ($tables->isEmpty())
                    <div class="management-empty"><span aria-hidden="true">✳</span><h3>No tables added yet</h3><p>Add table labels and seating capacity to start receiving reservation requests.</p></div>
                @else
                    <ul class="reservation-table-list">
                        @foreach ($tables as $table)
                            <li><span class="reservation-table-mark" aria-hidden="true">{{ $loop->iteration }}</span><span class="reservation-table-info"><strong>{{ $table->code }}</strong><small>{{ $table->capacity }} seats · {{ $table->is_active ? 'Available for booking' : 'Paused' }}</small></span></li>
                        @endforeach
                    </ul>
                @endif
                @if ($tables->hasPages())<div class="orders-pagination">{{ $tables->links() }}</div>@endif
            </section>

            <aside class="add-product-card reservation-table-form-card" aria-labelledby="add-table-title">
                <p class="eyebrow">FLOOR PLAN</p><h2 id="add-table-title">Add a table</h2><p class="add-product-intro">Use a short label your team recognizes. Capacity sets the largest party it can serve.</p>
                <form method="POST" action="{{ route('reservations.tables.store') }}" class="management-form">
                    @csrf
                    <label class="form-field" for="table-code"><span>Table label</span><input id="table-code" name="code" maxlength="30" autocomplete="off" value="{{ old('code') }}" required @if ($errors->has('code')) aria-invalid="true" aria-describedby="table-code-error" @endif @if ($firstInvalidField === 'code') autofocus @endif><x-input-error :messages="$errors->get('code')" id="table-code-error" /></label>
                    <label class="form-field" for="table-capacity"><span>Seats</span><input id="table-capacity" type="number" name="capacity" min="1" max="30" value="{{ old('capacity', 2) }}" required @if ($errors->has('capacity')) aria-invalid="true" aria-describedby="table-capacity-error" @endif @if ($firstInvalidField === 'capacity') autofocus @endif><x-input-error :messages="$errors->get('capacity')" id="table-capacity-error" /></label>
                    <button type="submit" class="checkout-submit">Add table <span aria-hidden="true">→</span></button>
                </form>
            </aside>
        </div>
    </section>
</x-app-layout>
