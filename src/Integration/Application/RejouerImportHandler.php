<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Application;

use App\Integration\Domain\ImportInconnu;
use App\Integration\Domain\ImportNonRejouable;
use App\Integration\Domain\ImportRepository;

// Rejoue un import avec le fichier conservé (bouton « Rejouer » ; l'API redépose le fichier).
final readonly class RejouerImportHandler
{
    public function __construct(private ImportRepository $imports, private PlanificateurImport $planificateur) {}

    /**
     * @throws ImportInconnu
     * @throws ImportNonRejouable
     */
    public function __invoke(string $importId): void
    {
        $import = $this->imports->parId($importId) ?? throw ImportInconnu::pourId($importId);
        if (!$import->statut->estTermine()) {
            throw ImportNonRejouable::enCours($importId);
        }
        $emplacement = $import->emplacement ?? throw ImportNonRejouable::sansFichier($importId);

        $import->rejouer();
        $this->imports->enregistrer($import);
        $this->planificateur->planifier(new ImporterLot($import->id, $emplacement));
    }
}
