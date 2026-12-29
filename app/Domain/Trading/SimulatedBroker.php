<?php

namespace App\Domain\Trading;

use stdClass;

class SimulatedBroker implements BrokerInterface
{
    public function fill(stdClass $order, array $quote, array $policy, bool $exit): array
    {
        $impact = $policy['slippage_bps'];
        $price = $exit
            ? intdiv($quote['bid'] * (10000 - $impact), 10000)
            : intdiv($quote['ask'] * (10000 + $impact) + 9999, 10000);
        $units = min($quote['liquidity'], $exit ? $order->filled : $order->remaining);
        if ($price <= 0 || (! $exit && $price > $order->limit_cents)) {
            $units = 0;
        }

        return ['units' => $units, 'price' => $price, 'fee' => self::fee($units * $price, $policy['fee_bps'])];
    }

    public static function fee(int $value, int $bps): int
    {
        return intdiv($value * $bps + 9999, 10000);
    }
}
