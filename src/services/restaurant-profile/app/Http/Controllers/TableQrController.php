<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\RestaurantTable;
use App\Models\TableQrToken;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

final class TableQrController
{
    public function index(Request $request, string $tenantSlug, string $branchSlug): JsonResponse
    {
        [$tenant, $branch] = $this->authorizedBranch($request, $tenantSlug, $branchSlug);
        $tables = $branch->tables()->orderBy('name')->get();

        return response()->json(['tables' => $tables->map(fn (RestaurantTable $table) => $this->tableData($table, $branch))]);
    }

    public function store(Request $request, string $tenantSlug, string $branchSlug): JsonResponse
    {
        [$tenant, $branch] = $this->authorizedBranch($request, $tenantSlug, $branchSlug);
        if ($failure = $this->rejectUnknownFields($request, ['name', 'seats'])) {
            return $failure;
        }
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:1', 'max:80', Rule::unique('restaurant_tables')->where('branch_id', $branch->id)],
            'seats' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'The given data was invalid.', 'errors' => $validator->errors()], 422);
        }

        [$table, $rawToken] = DB::transaction(function () use ($request, $tenant, $branch): array {
            $table = $branch->tables()->create([
                'tenant_id' => $tenant->id,
                'name' => $request->string('name')->toString(),
                'seats' => $request->integer('seats'),
            ]);
            $rawToken = $this->issueToken($table, $request);

            return [$table, $rawToken];
        });

        return response()->json([
            'table' => $this->tableData($table, $branch),
            'qr_token' => $rawToken,
        ], 201);
    }

    public function rotate(Request $request, string $tableId): JsonResponse
    {
        $table = $this->authorizedTable($request, $tableId);
        $rawToken = DB::transaction(function () use ($table, $request): string {
            $lockedTable = RestaurantTable::query()->whereKey($table->id)->lockForUpdate()->firstOrFail();
            $this->revokeTokens($lockedTable, $request);

            return $this->issueToken($lockedTable, $request);
        });
        $table->load('branch');

        return response()->json(['table' => $this->tableData($table, $table->branch), 'qr_token' => $rawToken]);
    }

    public function revoke(Request $request, string $tableId): Response
    {
        $table = $this->authorizedTable($request, $tableId);
        DB::transaction(fn () => $this->revokeTokens(
            RestaurantTable::query()->whereKey($table->id)->lockForUpdate()->firstOrFail(),
            $request,
        ));

        return response()->noContent();
    }

    public function resolve(Request $request): JsonResponse
    {
        if ($failure = $this->rejectUnknownFields($request, ['token'])) {
            return $failure;
        }
        $validator = Validator::make($request->all(), ['token' => ['required', 'string', 'regex:/^[A-Fa-f0-9]{64}$/']]);
        if ($validator->fails()) {
            return response()->json(['message' => 'The given data was invalid.', 'errors' => $validator->errors()], 422);
        }

        $qr = TableQrToken::query()
            ->where('token_hash', hash('sha256', strtolower($validator->validated()['token'])))
            ->whereNull('revoked_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with(['table.branch.tenant'])
            ->first();

        if (! $qr || ! $qr->table->is_active) {
            return response()->json(['type' => 'about:blank', 'title' => 'Not Found', 'status' => 404], 404);
        }

        $table = $qr->table;
        $branch = $table->branch;
        $tenant = $branch->tenant;

        return response()->json([
            'tenant' => ['id' => $tenant->public_id, 'name' => $tenant->name, 'slug' => $tenant->slug],
            'branch' => ['id' => $branch->public_id, 'name' => $branch->name, 'slug' => $branch->slug],
            'table' => $this->tableData($table, $branch),
            'country' => $branch->country_code ?? $tenant->country_code,
            'timezone' => $branch->timezone ?? $tenant->timezone,
            'currency' => $branch->currency ?? $tenant->currency,
            'locale' => $branch->locale ?? $tenant->locale,
        ]);
    }

    /** @return array{Tenant, Branch} */
    private function authorizedBranch(Request $request, string $tenantSlug, string $branchSlug): array
    {
        $tenant = Tenant::query()->where('slug', $tenantSlug)->firstOrFail();
        if ($tenant->public_id !== $request->attributes->get('identity_claims')->tenant_id) {
            abort(403);
        }

        $branch = Branch::query()->where('tenant_id', $tenant->id)->where('slug', $branchSlug)->firstOrFail();

        return [$tenant, $branch];
    }

    private function authorizedTable(Request $request, string $tableId): RestaurantTable
    {
        $table = RestaurantTable::query()->where('public_id', $tableId)->firstOrFail();
        if ($table->tenant->public_id !== $request->attributes->get('identity_claims')->tenant_id) {
            abort(403);
        }

        return $table;
    }

    private function issueToken(RestaurantTable $table, Request $request): string
    {
        $rawToken = bin2hex(random_bytes(32));
        $table->qrTokens()->create([
            'tenant_id' => $table->tenant_id,
            'branch_id' => $table->branch_id,
            'token_hash' => hash('sha256', $rawToken),
            'issued_by' => $request->attributes->get('identity_claims')->sub,
        ]);

        return $rawToken;
    }

    private function revokeTokens(RestaurantTable $table, Request $request): void
    {
        $table->qrTokens()->whereNull('revoked_at')->update([
            'revoked_at' => now(),
            'revoked_by' => $request->attributes->get('identity_claims')->sub,
            'updated_at' => now(),
        ]);
    }

    private function tableData(RestaurantTable $table, Branch $branch): array
    {
        return [
            'id' => $table->public_id,
            'branch_id' => $branch->public_id,
            'name' => $table->name,
            'seats' => $table->seats,
            'is_active' => $table->is_active,
        ];
    }

    private function rejectUnknownFields(Request $request, array $allowed): ?JsonResponse
    {
        $unknown = array_values(array_diff(array_keys($request->all()), $allowed));
        if ($unknown === []) {
            return null;
        }

        return response()->json([
            'message' => 'The given data was invalid.',
            'errors' => array_fill_keys($unknown, ['This field is not allowed.']),
        ], 422);
    }
}
