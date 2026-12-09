<?php

namespace App\View\Components;

use App\Tenancy\TenantManager;
use Illuminate\View\Component;
use Illuminate\View\View;

class GuestLayout extends Component
{
    public function __construct(private readonly TenantManager $tenancy)
    {
    }

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.guest', [
            'tenant' => $this->tenancy->tenant(),
        ]);
    }
}
