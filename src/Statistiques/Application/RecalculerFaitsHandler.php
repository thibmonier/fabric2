<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Application;

use App\Statistiques\Domain\FaitQuotidienProjet;
use App\Statistiques\Domain\FaitsProjetRepository;
use App\Statistiques\Domain\ProjetIntrouvable;
use App\Statistiques\Domain\SourceFaits;

/** Recalcule le fait d'un projet pour un jour à partir des données sources (ADR-003) ; rejouable sans doublon. */
final readonly class RecalculerFaitsHandler
{
    public function __construct(private SourceFaits $source, private FaitsProjetRepository $faits) {}

    /** @throws ProjetIntrouvable */
    public function __invoke(RecalculerFaits $commande): FaitQuotidienProjet
    {
        $sommes = $this->source->sommes($commande->projetId, $commande->jour) ?? throw ProjetIntrouvable::pourId($commande->projetId);
        $fait = new FaitQuotidienProjet($commande->projetId, $commande->jour, $sommes->consomme, $sommes->resteAFaire);
        $this->faits->enregistrer($fait);

        return $fait;
    }
}
