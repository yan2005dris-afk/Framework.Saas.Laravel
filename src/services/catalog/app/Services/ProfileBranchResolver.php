<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ProfileBranchResolver
{
    /** @return array{tenant_id: string, branch_id: string, currency: string} */
    public function resolve(string $tenantSlug, string $branchSlug): array
    {
        $baseUrl = rtrim((string) config('services.profile.url'), '/');
        if ($baseUrl === '') {
            abort(503, 'Restaurant Profile is unavailable.');
        }

        $path = '/api/v1/tenants/'.rawurlencode($tenantSlug).'/branches/'.rawurlencode($branchSlug);

        try {
            $response = Http::acceptJson()
                ->connectTimeout((int) config('services.profile.connect_timeout', 2))
                ->timeout((int) config('services.profile.timeout', 5))
                ->get($baseUrl.$path);
        } catch (ConnectionException) {
            abort(503, 'Restaurant Profile is unavailable.');
        }

        if ($response->status() === 404) {
            abort(404, 'Restaurant branch was not found.');
        }

        if (!$response->successful()) {
            abort(503, 'Restaurant Profile is unavailable.');
        }

        $tenantId = $response->json('tenant.id');
        $branchId = $response->json('branch.id');
        $currency = $response->json('currency');

        if (!is_string($tenantId) || !Str::isUuid($tenantId)
            || !is_string($branchId) || !Str::isUuid($branchId)
            || !is_string($currency) || preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            abort(503, 'Restaurant Profile returned an invalid branch context.');
        }

        return ['tenant_id' => $tenantId, 'branch_id' => $branchId, 'currency' => $currency];
    }
}
