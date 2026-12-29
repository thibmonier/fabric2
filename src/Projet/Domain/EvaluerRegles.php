<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Applique les règles du CDC §10 aux faits d'un projet ; l'échéance non facturée, une alerte par échéance, a son propre cycle (RegleEcheanceNonFacturee). */
final readonly class EvaluerRegles
{
    /** @param iterable<RegleAlerte> $regles */
    public function __construct(private iterable $regles) {}

    /** @return list<ResultatRegle> */
    public function evaluer(FaitsProjet $faits, SeuilsAlertes $seuils): array
    {
        $resultats = [];
        foreach ($this->regles as $regle) {
            $resultat = $regle->evaluer($faits, $seuils->pour($regle->code()));
            null === $resultat || $resultats[] = $resultat;
        }

        return $resultats;
    }
}
