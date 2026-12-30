<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Application;

use App\Integration\Domain\Import;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Horloge;

/**
 * Même handler pour la commande, le Scheduler, l'API et le bouton de l'écran. Crée l'import (sans fichier) puis le confie à la file
 * des imports : le traitement est celui des CSV (ImporterLotHandler), seul l'adaptateur change.
 */
final readonly class LancerImportFloatHandler
{
    public const string SOURCE = Source::FLOAT_API;
    /** L'emplacement est symbolique : l'adaptateur Float ne lit aucun fichier. */
    public const string EMPLACEMENT = 'float://api';

    public function __construct(
        private SourceRepository $sources,
        private ImportRepository $imports,
        private PlanificateurImport $planificateur,
        private Horloge $horloge,
    ) {}

    /**
     * @return string l'identifiant de l'import à suivre
     *
     * @throws SourceInconnue
     * @throws ImportEnCours
     */
    public function __invoke(LancerImportFloat $commande): string
    {
        $source = $this->sources->parCode(self::SOURCE) ?? throw SourceInconnue::pourCode(self::SOURCE);
        if ($this->imports->enCoursPour($source)) {
            throw ImportEnCours::pourSource($source->code);
        }

        $import = Import::recevoir($this->imports->prochaineIdentite(), $source, TypeObjet::Affectations, $this->horloge->maintenant());
        $this->imports->enregistrer($import);
        $this->planificateur->planifier(new ImporterLot($import->id, self::EMPLACEMENT));

        return $import->id;
    }
}
