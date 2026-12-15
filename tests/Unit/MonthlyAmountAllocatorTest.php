<?php

namespace Tests\Unit;

use App\Support\MonthlyAmountAllocator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MonthlyAmountAllocatorTest extends TestCase
{
    public function test_it_splits_amount_evenly_and_preserves_every_cent(): void
    {
        $monthlyAmounts = MonthlyAmountAllocator::split(10000, 3);

        $this->assertSame([3334, 3333, 3333], $monthlyAmounts);
        $this->assertSame(10000, array_sum($monthlyAmounts));
    }

    public function test_it_rejects_invalid_month_counts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MonthlyAmountAllocator::split(10000, 0);
    }
}
