<?php

declare(strict_types=1);

// Story: US-055

namespace App\Projet\Application\Accueil;

use App\Projet\Domain\EcheanceAVenir;

/** Les prochaines échéances de l'accueil, la plus proche d'abord ; liste vide quand aucune ne tombe dans les 30 jours. */
final readonly class ProchainesEcheances
{
    /** @param list<EcheanceAVenir> $echeances */
    public function __construct(public array $echeances) {}
}
