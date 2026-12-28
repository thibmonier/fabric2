<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Application;

use App\Integration\Domain\Correspondance;
use App\Integration\Domain\CorrespondanceInvalide;
use App\Integration\Domain\CorrespondanceRepository;
use App\Integration\Domain\ReferentielInterne;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Horloge;

// Même handler pour l'écran et PUT /api/v1/correspondances. Rien n'est écrit si la cible n'existe pas.
final readonly class EnregistrerCorrespondanceHandler
{
    public function __construct(
        private SourceRepository $sources,
        private CorrespondanceRepository $correspondances,
        private ReferentielInterne $referentiel,
        private Horloge $horloge,
    ) {}

    /**
     * @throws SourceInconnue
     * @throws CorrespondanceInvalide
     */
    public function __invoke(EnregistrerCorrespondance $commande): void
    {
        $source = $this->sources->parCode($commande->source) ?? throw SourceInconnue::pourCode($commande->source);
        $type = TypeObjet::tryFrom($commande->type) ?? throw CorrespondanceInvalide::typeInconnu($commande->type);
        $cle = trim($commande->cleSource);
        if (!$type->estReference()) {
            throw CorrespondanceInvalide::typeNonRelie($type);
        }
        if ('' === $cle) {
            throw CorrespondanceInvalide::cleVide();
        }
        if (!$this->referentiel->existe($type, $commande->idInterne)) {
            throw CorrespondanceInvalide::cibleInexistante($type, $commande->idInterne);
        }

        $maintenant = $this->horloge->maintenant();
        $correspondance = $this->correspondances->parCle($source, $type, $cle);
        if ($correspondance instanceof Correspondance) {
            $correspondance->relier($commande->idInterne, $commande->auteur, $maintenant);
        } else {
            $correspondance = new Correspondance($this->correspondances->prochaineIdentite(), $source, $type, $cle, $commande->idInterne, $commande->auteur, $maintenant);
        }
        $this->correspondances->enregistrer($correspondance);
    }
}
