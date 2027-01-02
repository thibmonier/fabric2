<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Application;

use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\ImportInconnu;
use App\Integration\Domain\ImportNonRejouable;
use App\Integration\Domain\ImportRepository;
use App\Shared\Domain\Horloge;

// Rejoue un import avec le fichier conservé (bouton « Rejouer » ; l'API redépose le fichier).
final readonly class RejouerImportHandler
{
    public function __construct(private ImportRepository $imports, private PlanificateurImport $planificateur, private Horloge $horloge) {}

    /**
     * @throws ImportInconnu
     * @throws ImportNonRejouable
     * @throws ImportEnCours
     */
    public function __invoke(string $importId): void
    {
        $import = $this->imports->parId($importId) ?? throw ImportInconnu::pourId($importId);
        if (!$import->statut->estTermine()) {
            throw ImportNonRejouable::enCours($importId);
        }
        // La règle des 7 jours ne dépend pas du passage de la purge planifiée.
        $emplacement = $import->emplacement ?? throw ImportNonRejouable::sansFichier($importId);
        !$import->fichierPerime($this->horloge->maintenant()) || throw ImportNonRejouable::sansFichier($importId);
        if ($this->imports->enCoursPour($import->source, $import->source->alimentePlusieursTypes() ? $import->typeObjet : null)) {
            throw ImportEnCours::pourSource($import->source->code);
        }

        $import->rejouer();
        $this->imports->enregistrer($import);
        $this->planificateur->planifier(new ImporterLot($import->id, $emplacement));
    }
}
