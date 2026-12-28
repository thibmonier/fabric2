<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Application;

/** Message asynchrone : traiter le fichier conservé à `emplacement` pour l'import `importId`. */
final readonly class ImporterLot
{
    public function __construct(public string $importId, public string $emplacement) {}
}
