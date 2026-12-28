<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Application;

final readonly class RecalculerFaits
{
    public function __construct(public string $projetId, public \DateTimeImmutable $jour) {}
}
