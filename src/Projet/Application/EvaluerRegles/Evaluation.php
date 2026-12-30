<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Application\EvaluerRegles;

use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\ResultatRegle;
use App\Projet\Domain\StatutCalcule;

/** Résultat d'une évaluation : alertes de règles de projet et niveaux des échéances en retard ; rien n'est écrit. */
final readonly class Evaluation
{
    /**
     * @param list<ResultatRegle> $resultats
     * @param list<NiveauAlerte>  $niveauxEcheances
     */
    public function __construct(public array $resultats, public array $niveauxEcheances) {}

    public function statut(): StatutCalcule
    {
        return StatutCalcule::depuis([...array_map(static fn(ResultatRegle $r): NiveauAlerte => $r->niveau, $this->resultats), ...$this->niveauxEcheances]);
    }
}
