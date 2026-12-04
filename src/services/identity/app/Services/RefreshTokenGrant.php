<?php

namespace App\Services;

use App\Models\IdentitySession;

final readonly class RefreshTokenGrant
{
    public function __construct(public string $token, public int $expiresIn, public IdentitySession $session) {}
}
