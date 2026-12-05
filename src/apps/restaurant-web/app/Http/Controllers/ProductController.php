<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(TenantManager $tenancy): View
    {
        abort_unless($tenancy->id(), 404);
        Gate::authorize('viewAny', Product::class);

        return view('products.index', [
            'tenant' => $tenancy->tenant(),
            'products' => Product::query()->orderBy('name')->paginate(20),
        ]);
    }

    public function store(Request $request, TenantManager $tenancy): RedirectResponse
    {
        abort_unless($tenancy->id(), 404);
        Gate::authorize('create', Product::class);
        Product::create($this->validatedProduct($request, true));

        return to_route('products.index')->with('status', 'Producto creado.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);
        $product->update($this->validatedProduct($request, false));

        return to_route('products.index')->with('status', 'Producto actualizado.');
    }

    /** @return array{name:string, description?:?string, price:string, stock:int, is_active:bool} */
    private function validatedProduct(Request $request, bool $defaultActive): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'is_active' => ['sometimes', 'boolean'],
        ]) + ['is_active' => $request->has('is_active') ? $request->boolean('is_active') : $defaultActive];
    }
}
