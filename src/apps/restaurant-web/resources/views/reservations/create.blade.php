@section('page-title', 'Reserve a table')
<x-guest-layout>
    @php($firstInvalidField = collect(['date', 'time', 'duration_minutes', 'party_size', 'customer_name', 'customer_phone', 'customer_email'])->first(fn ($field) => $errors->has($field)))
    <section class="reservation-page" aria-labelledby="reservation-title">
        <header class="reservation-intro">
            <p class="eyebrow">{{ $tenant->name }} · TABLE RESERVATIONS</p>
            <h1 id="reservation-title">Save a place<span>.</span></h1>
            <p>Choose a time and party size to check availability. The restaurant will confirm your request.</p>
        </header>

        @if (session('status'))
            <div class="reservation-notice" role="status">{{ session('status') }}</div>
        @endif

        <form method="GET" action="{{ route('reservations.public.availability') }}" class="reservation-card reservation-form">
            <div class="reservation-fields">
                <label class="reservation-field" for="reservation-date">
                    <span>Date</span>
                    <input id="reservation-date" name="date" type="date" min="{{ now()->toDateString() }}" value="{{ old('date', $slot['date'] ?? request('date')) }}" required @if ($errors->has('date')) aria-invalid="true" aria-describedby="reservation-date-error" @endif @if ($firstInvalidField === 'date') autofocus @endif>
                    <x-input-error :messages="$errors->get('date')" id="reservation-date-error" />
                </label>
                <label class="reservation-field" for="reservation-time">
                    <span>Arrival time</span>
                    <input id="reservation-time" name="time" type="time" value="{{ old('time', $slot['time'] ?? request('time')) }}" required @if ($errors->has('time')) aria-invalid="true" aria-describedby="reservation-time-error" @endif @if ($firstInvalidField === 'time') autofocus @endif>
                    <x-input-error :messages="$errors->get('time')" id="reservation-time-error" />
                </label>
                <label class="reservation-field" for="reservation-duration">
                    <span>Stay length</span>
                    <select id="reservation-duration" name="duration_minutes" required @if ($errors->has('duration_minutes')) aria-invalid="true" aria-describedby="reservation-duration-error" @endif @if ($firstInvalidField === 'duration_minutes') autofocus @endif>
                        @foreach ([60 => '1 hour', 90 => '1.5 hours', 120 => '2 hours', 180 => '3 hours'] as $minutes => $label)
                            <option value="{{ $minutes }}" @selected((int) old('duration_minutes', $slot['duration_minutes'] ?? request('duration_minutes', 90)) === $minutes)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('duration_minutes')" id="reservation-duration-error" />
                </label>
                <label class="reservation-field" for="reservation-party-size">
                    <span>People</span>
                    <input id="reservation-party-size" name="party_size" type="number" min="1" max="30" value="{{ old('party_size', $slot['party_size'] ?? request('party_size', 2)) }}" required @if ($errors->has('party_size')) aria-invalid="true" aria-describedby="reservation-party-error" @endif @if ($firstInvalidField === 'party_size') autofocus @endif>
                    <x-input-error :messages="$errors->get('party_size')" id="reservation-party-error" />
                </label>
            </div>
            <button class="button-primary reservation-submit" type="submit">Check availability <span aria-hidden="true">→</span></button>
        </form>

        @isset($availableTables)
            @if ($availableTables->isEmpty())
                <p class="reservation-notice reservation-unavailable" role="status">No tables fit that time yet. Try another time or party size.</p>
            @else
                <section class="reservation-card reservation-request" aria-labelledby="request-title">
                    <p class="eyebrow">A TABLE IS AVAILABLE</p>
                    <h2 id="request-title">Send a request</h2>
                    <p>We found {{ $availableTables->count() }} suitable {{ \Illuminate\Support\Str::plural('table', $availableTables->count()) }}. We’ll assign the best fit and check availability again when you submit.</p>
                    <form method="POST" action="{{ route('reservations.public.store') }}" class="reservation-fields">
                        @csrf
                        @foreach (['date', 'time', 'duration_minutes', 'party_size'] as $field)
                            <input type="hidden" name="{{ $field }}" value="{{ $slot[$field] }}">
                        @endforeach
                        <label class="reservation-field" for="customer-name"><span>Your name</span><input id="customer-name" name="customer_name" autocomplete="name" value="{{ old('customer_name') }}" required @if ($errors->has('customer_name')) aria-invalid="true" aria-describedby="customer-name-error" @endif @if ($firstInvalidField === 'customer_name') autofocus @endif><x-input-error :messages="$errors->get('customer_name')" id="customer-name-error" /></label>
                        <label class="reservation-field" for="customer-phone"><span>Phone</span><input id="customer-phone" name="customer_phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('customer_phone') }}" required @if ($errors->has('customer_phone')) aria-invalid="true" aria-describedby="customer-phone-error" @endif @if ($firstInvalidField === 'customer_phone') autofocus @endif><x-input-error :messages="$errors->get('customer_phone')" id="customer-phone-error" /></label>
                        <label class="reservation-field" for="customer-email"><span>Email <small>optional</small></span><input id="customer-email" name="customer_email" type="email" autocomplete="email" value="{{ old('customer_email') }}" @if ($errors->has('customer_email')) aria-invalid="true" aria-describedby="customer-email-error" @endif @if ($firstInvalidField === 'customer_email') autofocus @endif><x-input-error :messages="$errors->get('customer_email')" id="customer-email-error" /></label>
                        @if ($errors->has('time'))<p class="reservation-error" role="alert">{{ $errors->first('time') }}</p>@endif
                        <button class="button-primary reservation-submit" type="submit">Request reservation <span aria-hidden="true">→</span></button>
                    </form>
                </section>
            @endif
        @endisset
    </section>
</x-guest-layout>
