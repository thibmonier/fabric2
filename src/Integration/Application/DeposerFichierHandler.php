<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Application;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\StockageFichiers;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Horloge;

// Même handler pour l'écran et l'API. Tout contrôle synchrone a lieu avant la première écriture : un rejet ne laisse rien.
final readonly class DeposerFichierHandler
{
    public function __construct(
        private SourceRepository $sources,
        private SourceAdapter $adaptateur,
        private StockageFichiers $stockage,
        private ImportRepository $imports,
        private PlanificateurImport $planificateur,
        private Horloge $horloge,
    ) {}

    /**
     * @return string l'identifiant de l'import à suivre
     *
     * @throws SourceInconnue
     * @throws FichierInvalide
     */
    public function __invoke(DeposerFichier $commande): string
    {
        $source = $this->sources->parCode($commande->source) ?? throw SourceInconnue::pourCode($commande->source);
        $type = TypeObjet::tryFrom($commande->type) ?? throw FichierInvalide::typeInconnu($commande->type);
        $this->adaptateur->verifier($commande->cheminTemporaire, $type);

        $emplacement = $this->stockage->conserver($commande->cheminTemporaire);
        $import = Import::recevoir($this->imports->prochaineIdentite(), $source, $type, $this->horloge->maintenant());
        $import->conserverFichier($emplacement);
        $this->imports->enregistrer($import);
        $this->planificateur->planifier(new ImporterLot($import->id, $emplacement));

        return $import->id;
    }
}
