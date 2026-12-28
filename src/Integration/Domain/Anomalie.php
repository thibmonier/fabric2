<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

final class Anomalie
{
    public function __construct(
        public readonly string $id,
        public readonly Import $import,
        public readonly int $ligne,
        public readonly TypeAnomalie $type,
        public readonly string $message,
        public bool $resolue = false,
    ) {}
}
