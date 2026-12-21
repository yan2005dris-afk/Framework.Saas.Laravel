@section('page-title', 'Reservations')
<x-app-layout>
    <section class="orders-page reservation-management-page">
        <div class="operations-intro">
            <div><p class="eyebrow">THE PASS · GUEST BOOKINGS</p><h1>Reservations<span>.</span></h1><p>Review guest requests and keep the dining room in sync.</p></div>
            @can('viewAny', \App\Models\DiningTable::class)<a href="{{ route('reservations.tables') }}" class="button-primary" wire:navigate>Manage tables <span aria-hidden="true">→</span></a>@endcan
        </div>

        @if (session('status'))<div class="operation-alert operation-success" role="status">{{ session('status') }}</div>@endif
        @if ($errors->has('status'))<div class="operation-alert operation-error" role="alert" tabindex="-1" autofocus>{{ $errors->first('status') }}</div>@endif

        <div class="order-toolbar">
            <form method="GET" class="order-filters" aria-label="Filter reservations">
                <label><span class="sr-only">Reservation status</span><select name="status"><option value="">All statuses</option>@foreach (\App\Models\Reservation::STATUSES as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                <label><span class="sr-only">Reservation date</span><input type="date" name="date" value="{{ $filters['date'] ?? '' }}" aria-label="Reservation date"></label>
                <button type="submit" class="filter-submit">Filter</button>
            </form>
        </div>

        <section class="orders-panel reservation-list-panel" aria-labelledby="reservation-list-title">
            <div class="panel-heading"><div><p class="eyebrow">GUEST BOOKINGS</p><h2 id="reservation-list-title">Upcoming and recent</h2></div><span class="result-count">{{ $reservations->total() }} {{ \Illuminate\Support\Str::plural('reservation', $reservations->total()) }}</span></div>
            @if ($reservations->isEmpty())
                <div class="orders-empty"><h3>No reservations in this view</h3><p>New guest requests will appear here.</p></div>
            @else
                <div class="orders-table-wrap reservation-desktop-list"><table class="orders-table reservation-table"><thead><tr><th scope="col">Guest</th><th scope="col">When</th><th scope="col">Party</th><th scope="col">Table</th><th scope="col">Status</th><th scope="col">Update</th></tr></thead><tbody>
                    @foreach ($reservations as $reservation)
                        <tr>
                            <td><strong>{{ $reservation->customer_name }}</strong><span class="customer-contact">{{ $reservation->customer_phone }}@if ($reservation->customer_email) · {{ $reservation->customer_email }}@endif</span></td>
                            <td>{{ $reservation->starts_at->format('D, d M · H:i') }}<span class="customer-contact">until {{ $reservation->ends_at->format('H:i') }}</span></td>
                            <td>{{ $reservation->party_size }} {{ \Illuminate\Support\Str::plural('guest', $reservation->party_size) }}</td>
                            <td>{{ $reservation->diningTable->code }}</td>
                            <td><span @class(['status-pill', 'status-pending' => $reservation->status === 'pending', 'status-completed' => $reservation->status === 'confirmed', 'status-cancelled' => $reservation->status === 'cancelled', 'status-ready' => $reservation->status === 'completed'])>{{ ucfirst($reservation->status) }}</span></td>
                            <td>
                                @if ($reservation->nextStatuses())
                                    <form method="POST" action="{{ route('reservations.status', $reservation) }}" class="reservation-status-form">
                                        @csrf @method('PATCH')
                                        <label class="sr-only" for="reservation-status-{{ $reservation->id }}">Update {{ $reservation->customer_name }}’s reservation</label>
                                        <select id="reservation-status-{{ $reservation->id }}" name="status" required>
                                            @foreach ($reservation->nextStatuses() as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach
                                        </select>
                                        <button class="filter-submit" type="submit">Save</button>
                                    </form>
                                @else
                                    <span class="customer-contact">Closed</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody></table></div>
                <ul class="reservation-mobile-list" aria-label="Reservations">
                    @foreach ($reservations as $reservation)
                        <li class="reservation-mobile-card">
                            <div class="reservation-mobile-heading">
                                <div><h3>{{ $reservation->customer_name }}</h3><p>{{ $reservation->customer_phone }}@if ($reservation->customer_email) · {{ $reservation->customer_email }}@endif</p></div>
                                <span @class(['status-pill', 'status-pending' => $reservation->status === 'pending', 'status-completed' => $reservation->status === 'confirmed', 'status-cancelled' => $reservation->status === 'cancelled', 'status-ready' => $reservation->status === 'completed'])>{{ ucfirst($reservation->status) }}</span>
                            </div>
                            <dl class="reservation-mobile-details">
                                <div><dt>When</dt><dd>{{ $reservation->starts_at->format('D, d M · H:i') }}–{{ $reservation->ends_at->format('H:i') }}</dd></div>
                                <div><dt>Party</dt><dd>{{ $reservation->party_size }} {{ \Illuminate\Support\Str::plural('guest', $reservation->party_size) }}</dd></div>
                                <div><dt>Table</dt><dd>{{ $reservation->diningTable->code }}</dd></div>
                            </dl>
                            @if ($reservation->nextStatuses())
                                <form method="POST" action="{{ route('reservations.status', $reservation) }}" class="reservation-status-form">
                                    @csrf @method('PATCH')
                                    <label class="sr-only" for="mobile-reservation-status-{{ $reservation->id }}">Update {{ $reservation->customer_name }}’s reservation</label>
                                    <select id="mobile-reservation-status-{{ $reservation->id }}" name="status" required>
                                        @foreach ($reservation->nextStatuses() as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach
                                    </select>
                                    <button class="filter-submit" type="submit">Save</button>
                                </form>
                            @else
                                <p class="reservation-closed">No further updates</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="orders-pagination">{{ $reservations->links() }}</div>
            @endif
        </section>
    </section>
</x-app-layout>
