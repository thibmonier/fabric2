<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Application;

use App\Integration\Domain\Source;
use App\Integration\Domain\SourceRepository;

final readonly class ListerSourcesHandler
{
    public function __construct(private SourceRepository $sources) {}

    /** @return list<Source> */
    public function __invoke(): array
    {
        return $this->sources->toutes();
    }
}
