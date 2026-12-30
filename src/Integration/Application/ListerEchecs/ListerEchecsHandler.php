<?php

declare(strict_types=1);

// Story: US-016

namespace App\Integration\Application\ListerEchecs;

use App\Integration\Domain\EchecsTraitement;
use App\Integration\Domain\EchecTraitement;

/** Échecs de traitement affichés sur l'écran Imports (droit IMPORTER exigé par l'appelant), le plus récent d'abord. */
final readonly class ListerEchecsHandler
{
    public function __construct(private EchecsTraitement $echecs) {}

    /** @return list<EchecTraitement> */
    public function __invoke(): array
    {
        $echecs = $this->echecs->tous();
        usort($echecs, static fn(EchecTraitement $a, EchecTraitement $b): int => ($b->date?->getTimestamp() ?? 0) <=> ($a->date?->getTimestamp() ?? 0));

        return $echecs;
    }
}
