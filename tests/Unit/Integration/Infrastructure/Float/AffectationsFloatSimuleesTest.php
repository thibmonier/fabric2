<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Float;

use App\Integration\Domain\AllocationFloat;
use App\Integration\Infrastructure\Float\AffectationsFloatSimulees;
use PHPUnit\Framework\TestCase;

final class AffectationsFloatSimuleesTest extends TestCase
{
    public function testLeJeuFictifDuDepotEstLu(): void
    {
        $allocations = iterator_to_array((new AffectationsFloatSimulees(\dirname(__DIR__, 5) . '/fixtures/float/affectations.json'))->allocations(), false);

        self::assertNotSame([], $allocations);
        self::assertContainsOnlyInstancesOf(AllocationFloat::class, $allocations);
    }
}
