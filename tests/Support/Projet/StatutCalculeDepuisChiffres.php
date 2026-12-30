<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\Centiemes;
use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\EvaluerRegles;
use App\Projet\Domain\FaitsProjet;
use App\Projet\Domain\SeuilsAlertes;
use App\Projet\Domain\StatutCalcule;
use App\Projet\Domain\StatutCalculeProjets;

/** Le statut calculé d'après les seuls chiffres du projet (règles réelles du Domain), pour les tests des cas d'usage qui n'en dépendent qu'à la marge. */
final readonly class StatutCalculeDepuisChiffres implements StatutCalculeProjets
{
    public function __construct(private ChiffresProjet $chiffres) {}

    public function duProjet(string $projetId): StatutCalcule
    {
        $c = $this->chiffres->duProjet($projetId);
        $faits = new FaitsProjet(
            Centiemes::depuis($c->consomme),
            null === $c->budgetRevise ? null : Centiemes::depuis($c->budgetRevise),
            null === $c->atterrissage ? null : Centiemes::depuis($c->atterrissage),
            false,
            false,
            0,
            null,
        );

        return StatutCalcule::depuis(array_map(static fn($r) => $r->niveau, EvaluerRegles::duCdc()->evaluer($faits, SeuilsAlertes::parDefaut())));
    }
}
