<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\Reservation;
use App\Models\Tenant;
use App\Services\ReservationService;
use App\Services\ReservationWorkflow;
use App\Tenancy\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request, TenantManager $tenancy): View
    {
        $this->currentTenant($tenancy);
        Gate::authorize('viewAny', Reservation::class);
        $filters = $request->validate([
            'status' => ['nullable', 'in:'.implode(',', Reservation::STATUSES)],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $reservations = Reservation::query()
            ->with('diningTable')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate('starts_at', $date))
            ->orderBy('starts_at')
            ->paginate(20)
            ->withQueryString();

        return view('reservations.index', compact('reservations', 'filters'));
    }

    public function updateStatus(Request $request, Reservation $reservation, TenantManager $tenancy, ReservationWorkflow $workflow): RedirectResponse
    {
        $this->currentTenant($tenancy);
        Gate::authorize('updateStatus', $reservation);
        $data = $request->validate(['status' => ['required', 'in:'.implode(',', Reservation::STATUSES)]]);
        $workflow->transition($reservation, $data['status']);

        return to_route('reservations.index', array_filter([
            'status' => $request->query('status'),
            'date' => $request->query('date'),
        ]))
            ->with('status', __('Reservation updated.'));
    }

    public function create(TenantManager $tenancy): View
    {
        abort_if($tenancy->id() === null, 404);

        return view('reservations.create', ['tenant' => $tenancy->tenant()]);
    }

    public function availability(Request $request, TenantManager $tenancy, ReservationService $reservations): View|RedirectResponse
    {
        $tenant = $this->currentTenant($tenancy);
        $slot = $this->validatedSlot($request);
        [$startsAt, $endsAt] = $this->slotTimes($slot);

        return view('reservations.create', [
            'tenant' => $tenant,
            'slot' => $slot,
            'availableTables' => $reservations->availableTables($tenant, $startsAt, $endsAt, (int) $slot['party_size']),
        ]);
    }

    public function store(Request $request, TenantManager $tenancy, ReservationService $reservations): RedirectResponse
    {
        $tenant = $this->currentTenant($tenancy);
        $data = $request->validate($this->slotRules() + [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:50'],
            'customer_email' => ['nullable', 'email', 'max:255'],
        ]);
        [$startsAt, $endsAt] = $this->slotTimes($data);

        $reservation = $reservations->reserveForGuest(
            $tenant,
            $startsAt,
            $endsAt,
            (int) $data['party_size'],
            ['name' => $data['customer_name'], 'phone' => $data['customer_phone'], 'email' => $data['customer_email'] ?? null],
        );

        if ($reservation === null) {
            return back()->withErrors(['time' => __('That time is no longer available. Please choose another time.')])->withInput();
        }

        return to_route('reservations.public.create')->with('status', __('Your reservation request has been received. The restaurant will confirm it shortly.'));
    }

    public function tables(TenantManager $tenancy): View
    {
        $this->currentTenant($tenancy);
        Gate::authorize('viewAny', DiningTable::class);

        return view('reservations.tables', ['tables' => DiningTable::query()->orderBy('code')->paginate(20)]);
    }

    public function storeTable(Request $request, TenantManager $tenancy): RedirectResponse
    {
        $tenant = $this->currentTenant($tenancy);
        Gate::authorize('create', DiningTable::class);

        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9 -]*$/',
                Rule::unique('dining_tables', 'code')->where(fn ($query) => $query->where('tenant_id', $tenant->id)),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        $tenant->diningTables()->create($data);

        return to_route('reservations.tables')->with('status', __('Table added to your floor plan.'));
    }

    /** @return array{date:string,time:string,duration_minutes:string,party_size:string} */
    private function validatedSlot(Request $request): array
    {
        return $request->validate($this->slotRules());
    }

    /** @return array<string, array<int, string>> */
    private function slotRules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:240'],
            'party_size' => ['required', 'integer', 'min:1', 'max:30'],
        ];
    }

    /** @param array{date:string,time:string,duration_minutes:string,party_size:string} $slot
     * @return array{0:CarbonImmutable,1:CarbonImmutable}
     */
    private function slotTimes(array $slot): array
    {
        $startsAt = CarbonImmutable::createFromFormat('!Y-m-d H:i', $slot['date'].' '.$slot['time'], config('app.timezone'));
        if ($startsAt === false || $startsAt->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages(['time' => __('Choose a future reservation time.')]);
        }

        return [$startsAt, $startsAt->addMinutes((int) $slot['duration_minutes'])];
    }

    private function currentTenant(TenantManager $tenancy): Tenant
    {
        $tenant = $tenancy->tenant();
        abort_if($tenant === null, 404);

        return $tenant;
    }
}
