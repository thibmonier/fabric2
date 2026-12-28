<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Shared\Domain\Horloge;

final class HorlogeFixe implements Horloge
{
    public function __construct(public \DateTimeImmutable $instant = new \DateTimeImmutable('2026-12-28T10:00:00+01:00')) {}

    public function maintenant(): \DateTimeImmutable
    {
        return $this->instant;
    }
}
