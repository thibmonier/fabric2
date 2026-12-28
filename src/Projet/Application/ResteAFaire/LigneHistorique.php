<?php

declare(strict_types=1);

// Story: US-034

namespace App\Projet\Application\ResteAFaire;

use App\Projet\Domain\ResteAFaire;

/** Une saisie de l'historique ; `remplace` est la valeur de la saisie précédente du même auteur le même jour, sinon nul. */
final readonly class LigneHistorique
{
    public function __construct(public ResteAFaire $saisie, public ?string $remplace) {}
}
