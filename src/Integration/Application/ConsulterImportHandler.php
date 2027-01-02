<?php

declare(strict_types=1);

// Story: US-002, US-004

namespace App\Integration\Application;

use App\Integration\Domain\Import;
use App\Integration\Domain\ImportInconnu;
use App\Integration\Domain\ImportRepository;

// Même handler pour l'écran de suivi (CA-3) et GET /api/v1/imports/{id}.
final readonly class ConsulterImportHandler
{
    public const int ANOMALIES_AFFICHEES = 200;

    public function __construct(private ImportRepository $imports) {}

    /** @throws ImportInconnu */
    public function __invoke(string $id): SuiviImport
    {
        $import = $this->imports->parId($id) ?? throw ImportInconnu::pourId($id);

        return self::vue($import, $this->imports->nombresAnomalies([$import])[$import->id], $this->anomalies($import));
    }

    /** @return list<AnomalieVue> */
    private function anomalies(Import $import): array
    {
        $vues = [];
        foreach ($this->imports->anomaliesDe($import, self::ANOMALIES_AFFICHEES) as $anomalie) {
            $vues[] = AnomalieVue::depuis($anomalie);
        }

        return $vues;
    }

    /** @param list<AnomalieVue> $anomalies */
    public static function vue(Import $import, int $nombreAnomalies, array $anomalies = []): SuiviImport
    {
        return new SuiviImport(
            $import->id,
            $import->source->libelle,
            $import->typeObjet->libelle(),
            $import->statut->value,
            $import->statut->libelle(),
            $import->statut->estTermine(),
            $import->lignes,
            $nombreAnomalies,
            $anomalies,
            $import->recuLe,
            $import->appliqueLe,
            $import->source->code,
            $import->statut->estTermine() && null !== $import->emplacement,
            $import->nomFichier,
            $import->donneesAu,
        );
    }
}
