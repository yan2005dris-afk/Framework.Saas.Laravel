<?php

namespace App\Http\Controllers;

use App\Models\Principal;
use App\Services\AccessTokenIssuer;
use App\Services\InvalidRefreshToken;
use App\Services\RefreshTokenService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Throwable;

final class AuthController
{
    public function __construct(
        private readonly AccessTokenIssuer $tokens,
        private readonly RefreshTokenService $refreshTokens,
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
        return $this->login($request, 'customer');
    }

    public function loginStaff(Request $request): JsonResponse
    {
        return $this->login($request, 'staff');
    }

    public function refresh(Request $request): JsonResponse
    {
        $payload = $this->payload($request, ['refresh_token']);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }

        $validator = Validator::make($payload, ['refresh_token' => ['required', 'string', 'min:32', 'max:512']]);
        if ($validator->fails()) {
            return $this->validationProblem($request, $validator->errors()->toArray());
        }

        try {
            $refreshGrant = $this->refreshTokens->rotate($payload['refresh_token']);
        } catch (InvalidRefreshToken) {
            return $this->problem($request, 401, 'Invalid refresh token', 'invalid_grant', 'Refresh token is invalid.');
        }

        $principal = Principal::query()->whereKey($refreshGrant->session->principal_id)
            ->where('tenant_id', $refreshGrant->session->tenant_id)->first();
        if ($principal === null) {
            $this->refreshTokens->revoke($refreshGrant->token);
            return $this->problem($request, 401, 'Invalid refresh token', 'invalid_grant', 'Refresh token is invalid.');
        }

        try {
            $accessGrant = $this->tokens->issue($principal);
        } catch (Throwable $exception) {
            $this->refreshTokens->revoke($refreshGrant->token);
            throw $exception;
        }

        return $this->tokenSet($accessGrant->token, $accessGrant->expiresIn, $refreshGrant->token, $refreshGrant->expiresIn);
    }

    public function logout(Request $request): Response
    {
        $payload = $this->payload($request, ['refresh_token']);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }

        $validator = Validator::make($payload, ['refresh_token' => ['required', 'string', 'min:32', 'max:512']]);
        if ($validator->fails()) {
            return $this->validationProblem($request, $validator->errors()->toArray());
        }

        $this->refreshTokens->revoke($payload['refresh_token']);

        return response()->noContent();
    }

    private function login(Request $request, string $actorType): JsonResponse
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
            ->where('actor_type', $actorType)->where('email', $payload['email'])->first();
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
        $refreshGrant = $this->refreshTokens->createFor($principal);

        return $this->tokenSet($accessGrant->token, $accessGrant->expiresIn, $refreshGrant->token, $refreshGrant->expiresIn);
    }

    private function tokenSet(string $accessToken, int $accessTtl, string $refreshToken, int $refreshTtl): JsonResponse
    {
        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $accessToken,
            'expires_in' => $accessTtl,
            'refresh_token' => $refreshToken,
            'refresh_expires_in' => $refreshTtl,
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
