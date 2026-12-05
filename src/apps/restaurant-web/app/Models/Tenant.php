<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

#[Fillable(['name', 'slug'])]
class Tenant extends Model
{
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function diningTables(): HasMany
    {
        return $this->hasMany(DiningTable::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * URL absoluta del subdominio del tenant conservando esquema y puerto.
     */
    public function url(Request $request, string $path = ''): string
    {
        $host = $request->getHost();
        $base = str_contains($host, '.')
            ? $this->slug.'.'.explode('.', $host, 2)[1]
            : $this->slug.'.'.$host;

        $port = $request->getPort();
        $defaultPort = $request->getScheme() === 'https' ? 443 : 80;

        return $request->getScheme().'://'.$base.($port !== $defaultPort ? ':'.$port : '').$path;
    }
}
