<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

interface SourceRepository
{
    public function parCode(string $code): ?Source;

    /** @return list<Source> triées par code */
    public function toutes(): array;
}
