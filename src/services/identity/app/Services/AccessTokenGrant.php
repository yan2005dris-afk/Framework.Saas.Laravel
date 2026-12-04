<?php

namespace App\Services;

final readonly class AccessTokenGrant
{
    public function __construct(public string $token, public int $expiresIn) {}
}
