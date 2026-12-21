<?php

namespace App\Domain\MarketData;

use RuntimeException;

class ProviderQuotaExceeded extends RuntimeException
{
    public function __construct(string $message, public readonly int $retryAfter)
    {
        parent::__construct($message);
    }
}
