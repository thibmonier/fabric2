<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Application;

use App\Integration\Domain\CorrespondanceRepository;

final readonly class ListerCorrespondancesHandler
{
    public function __construct(private CorrespondanceRepository $correspondances) {}

    /** @return list<CorrespondanceVue> */
    public function __invoke(): array
    {
        return array_map(CorrespondanceVue::depuis(...), $this->correspondances->toutes());
    }
}
