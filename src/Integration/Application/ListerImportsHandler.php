<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Application;

use App\Integration\Domain\ImportRepository;

final readonly class ListerImportsHandler
{
    public const int RECENTS = 20;

    public function __construct(private ImportRepository $imports) {}

    /** @return list<SuiviImport> sans le détail des anomalies, les plus récents d'abord */
    public function __invoke(): array
    {
        $recents = $this->imports->derniers(self::RECENTS);
        $nombres = $this->imports->nombresAnomalies($recents);

        $suivis = [];
        foreach ($recents as $import) {
            $suivis[] = ConsulterImportHandler::vue($import, $nombres[$import->id]);
        }

        return $suivis;
    }
}
