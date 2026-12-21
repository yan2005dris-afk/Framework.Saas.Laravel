<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * JWT HS256 mínimo, firmado con la APP_KEY de la aplicación.
 *
 * Evita añadir una dependencia externa al stack local. Los claims incluyen
 * siempre tenant_id y sub (usuario), que el middleware usa para fijar el
 * contexto multitenant de la petición.
 */
final class Jwt
{
    /** @param array<string, mixed> $claims */
    public static function issue(array $claims): string
    {
        $payload = $claims + [
            'iss' => config('app.url'),
            'iat' => time(),
            'exp' => time() + (int) config('api.token_ttl_minutes', 60) * 60,
            'jti' => (string) Str::uuid(),
        ];

        $segments = [
            self::encode(['typ' => 'JWT', 'alg' => 'HS256']),
            self::encode($payload),
        ];

        $segments[] = self::base64Url(hash_hmac('sha256', implode('.', $segments), self::secret(), true));

        return implode('.', $segments);
    }

    /** @return array<string, mixed>|null */
    public static function verify(string $token): ?array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return null;
        }

        [$header, $payload, $signature] = $parts;
        $headerClaims = json_decode(self::decode($header), true);

        if (! is_array($headerClaims) || ($headerClaims['alg'] ?? null) !== 'HS256') {
            return null;
        }

        $expected = self::base64Url(hash_hmac('sha256', $header.'.'.$payload, self::secret(), true));

        if (! hash_equals($expected, $signature)) {
            return null;
        }

        $claims = json_decode(self::decode($payload), true);

        if (! is_array($claims) || ! isset($claims['exp']) || (int) $claims['exp'] < time()) {
            return null;
        }

        return $claims;
    }

    /** @param array<string, mixed> $value */
    private static function encode(array $value): string
    {
        return self::base64Url(json_encode($value, JSON_THROW_ON_ERROR));
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function decode(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }

    private static function secret(): string
    {
        $key = (string) config('app.key');

        // `docker compose exec` no ejecuta el entrypoint: la clave generada
        // localmente vive en el volumen de storage y se lee como respaldo.
        if ($key === '') {
            $file = storage_path('app/.app-key');
            if (is_file($file)) {
                $key = trim((string) file_get_contents($file));
            }
        }

        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true);
        }

        if ($key === false || strlen($key) !== 32) {
            throw new \RuntimeException('JWT signing requires a valid 32-byte APP_KEY.');
        }

        return $key;
    }
}
