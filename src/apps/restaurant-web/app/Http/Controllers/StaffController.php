<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request, TenantManager $tenancy): View
    {
        $tenant = $tenancy->tenant();
        abort_unless($tenant, 404);

        $search = trim((string) $request->query('q', ''));

        $staff = $tenant->users()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.mb_strtolower($search).'%';

                $query->where(function ($inner) use ($like): void {
                    $inner->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('staff.index', [
            'tenant' => $tenant,
            'staff' => $staff,
            'search' => $search,
        ]);
    }

    public function store(Request $request, TenantManager $tenancy): RedirectResponse
    {
        $tenant = $tenancy->tenant();
        abort_unless($tenant, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'role' => ['required', Rule::in(User::STAFF_ROLES)],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $tenant->users()->create($data);

        return to_route('staff.index')->with('status', 'Personal creado.');
    }
}
