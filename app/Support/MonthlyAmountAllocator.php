<?php

namespace App\Support;

use InvalidArgumentException;

final class MonthlyAmountAllocator
{
    public static function split(int $totalCents, int $monthCount): array
    {
        if ($totalCents < 0 || $monthCount < 1) {
            throw new InvalidArgumentException('A non-negative amount and at least one month are required.');
        }

        $baseCents = intdiv($totalCents, $monthCount);
        $remainderCents = $totalCents % $monthCount;
        $monthlyAmounts = array_fill(0, $monthCount, $baseCents);

        for ($index = 0; $index < $remainderCents; $index++) {
            $monthlyAmounts[$index]++;
        }

        return $monthlyAmounts;
    }
}
