<?php

namespace App\Http\Controllers;

use App\Models\Principal;
use App\Services\AccessTokenIssuer;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

final class AuthController
{
    public function __construct(
        private readonly AccessTokenIssuer $tokens,
    ) {}

    public function registerCustomer(Request $request): JsonResponse
    {
        $payload = $this->payload($request, ['tenant_id', 'name', 'email', 'password']);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }

        if (is_string($payload['name'] ?? null)) {
            $payload['name'] = trim($payload['name']);
        }
        if (is_string($payload['email'] ?? null)) {
            $payload['email'] = strtolower(trim($payload['email']));
        }

        $validator = Validator::make($payload, [
            'tenant_id' => ['required', 'uuid'],
            'name' => ['required', 'string', 'min:1', 'max:160'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', 'min:12', 'max:128'],
        ]);
        if ($validator->fails()) {
            return $this->validationProblem($request, $validator->errors()->toArray());
        }

        $tenantId = strtolower($payload['tenant_id']);
        $name = $payload['name'];
        $email = $payload['email'];
        if ($name === '') {
            return $this->validationProblem($request, ['name' => ['The name field is required.']]);
        }

        // Hash before checking for an existing account so duplicate registration has comparable work.
        $credentialHash = Hash::make($payload['password']);
        try {
            DB::transaction(function () use ($tenantId, $name, $email, $credentialHash): void {
                if (Principal::query()->where('tenant_id', $tenantId)->where('actor_type', 'customer')->where('email', $email)->exists()) {
                    return;
                }

                $principal = Principal::query()->create([
                    'tenant_id' => $tenantId,
                    'actor_type' => 'customer',
                    'name' => $name,
                    'email' => $email,
                    'credential_hash' => $credentialHash,
                ]);
                $principal->assignScopes(['customer']);
            });
        } catch (QueryException $exception) {
            $duplicate = Principal::query()->where('tenant_id', $tenantId)
                ->where('actor_type', 'customer')->where('email', $email)->exists();
            if (! $duplicate) {
                throw $exception;
            }
        }

        return response()->json(['message' => 'If the address is eligible, registration has been accepted.'], 202);
    }

    public function loginCustomer(Request $request): JsonResponse
    {
        $payload = $this->payload($request, ['tenant_id', 'email', 'password']);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }

        if (is_string($payload['tenant_id'] ?? null)) {
            $payload['tenant_id'] = strtolower($payload['tenant_id']);
        }
        if (is_string($payload['email'] ?? null)) {
            $payload['email'] = strtolower(trim($payload['email']));
        }

        $validator = Validator::make($payload, [
            'tenant_id' => ['required', 'uuid'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', 'min:1', 'max:128'],
        ]);
        if ($validator->fails()) {
            return $this->validationProblem($request, $validator->errors()->toArray());
        }

        $principal = Principal::query()->where('tenant_id', $payload['tenant_id'])
            ->where('actor_type', 'customer')->where('email', $payload['email'])->first();
        $hash = $principal?->credential_hash;
        if (! is_string($hash) || (password_get_info($hash)['algoName'] ?? null) !== 'argon2id') {
            $hash = app('identity.dummy_credential_hash');
            $principal = null;
        }

        $passwordMatches = Hash::check($payload['password'], $hash);
        $hasAllowedScope = $principal !== null && $principal->scopes()->exists();
        if (! $passwordMatches || ! $hasAllowedScope) {
            return $this->problem($request, 401, 'Invalid credentials', 'invalid_credentials', 'Credentials are invalid or the account cannot authenticate.');
        }

        if (Hash::needsRehash($hash)) {
            $principal->forceFill(['credential_hash' => Hash::make($payload['password'])])->save();
        }

        $accessGrant = $this->tokens->issue($principal);

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $accessGrant->token,
            'expires_in' => $accessGrant->expiresIn,
        ]);
    }

    private function payload(Request $request, array $allowedFields): array|JsonResponse
    {
        $decoded = json_decode($request->getContent());
        if (! $request->isJson() || ! is_object($decoded)) {
            return $this->problem($request, 400, 'Invalid request', 'invalid_request', 'A JSON object is required.');
        }

        $payload = get_object_vars($decoded);
        $unexpected = array_diff(array_keys($payload), $allowedFields);
        if ($unexpected !== []) {
            return $this->problem($request, 400, 'Invalid request', 'invalid_request', 'The request contains unsupported fields.');
        }

        return $payload;
    }

    private function validationProblem(Request $request, array $errors): JsonResponse
    {
        return $this->problem($request, 422, 'Validation failed', 'validation_failed', 'The request is not valid.', $errors);
    }

    private function problem(Request $request, int $status, string $title, string $code, string $detail, array $errors = []): JsonResponse
    {
        $response = response()->json([
            'type' => 'about:blank',
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'instance' => '/'.$request->path(),
            'code' => $code,
            ...($errors === [] ? [] : ['errors' => $errors]),
        ], $status);

        return $response->header('Content-Type', 'application/problem+json');
    }
}
