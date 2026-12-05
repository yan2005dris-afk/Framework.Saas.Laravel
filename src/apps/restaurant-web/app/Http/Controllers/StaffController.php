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
    public function index(TenantManager $tenancy): View
    {
        $tenant = $tenancy->tenant();
        abort_unless($tenant, 404);

        return view('staff.index', [
            'tenant' => $tenant,
            'staff' => $tenant->users()->orderBy('name')->get(),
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