<?php

namespace App\Domain\Trading;

use stdClass;

interface BrokerInterface
{
    /** @param array<string, mixed> $quote
     * @param  array<string, int>  $policy
     * @return array{units: int, price: int, fee: int}
     */
    public function fill(stdClass $order, array $quote, array $policy, bool $exit): array;
}
