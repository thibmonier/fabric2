<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Application;

use App\Integration\Domain\ImportInconnu;
use App\Integration\Domain\ImportRepository;

// Même handler pour l'écran de correction et GET /api/v1/imports/{id}/anomalies.
final readonly class ListerAnomaliesHandler
{
    public const int LIMITE = 1000;

    public function __construct(private ImportRepository $imports) {}

    /**
     * @return list<AnomalieVue> par ligne, résolues comprises (historique)
     *
     * @throws ImportInconnu
     */
    public function __invoke(string $importId): array
    {
        $import = $this->imports->parId($importId) ?? throw ImportInconnu::pourId($importId);

        return array_map(AnomalieVue::depuis(...), $this->imports->anomaliesDe($import, self::LIMITE));
    }
}
