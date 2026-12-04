<?php

namespace App\Services;

use RuntimeException;

class InvalidRefreshToken extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Refresh token is invalid.');
    }
}
