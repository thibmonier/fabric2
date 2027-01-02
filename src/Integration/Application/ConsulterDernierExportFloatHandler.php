<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Application;

use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\Source;

/** Le dernier import appliqué de l'export « people » de Float : ce qui reste inchangé quand un dépôt est refusé. */
final readonly class ConsulterDernierExportFloatHandler
{
    public function __construct(private ImportRepository $imports) {}

    public function __invoke(): ?SuiviImport
    {
        $import = $this->imports->dernierDeLaSource(Source::FLOAT_PEOPLE, true);

        return $import instanceof Import ? ConsulterImportHandler::vue($import, $this->imports->nombresAnomalies([$import])[$import->id]) : null;
    }
}
