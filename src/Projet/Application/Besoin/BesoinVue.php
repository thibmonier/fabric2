<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Application\Besoin;

use App\Projet\Domain\Besoin;
use App\Statistiques\Domain\Quantite;

final readonly class BesoinVue
{
    /** @param Quantite $nonCouvert jours non couverts, cumulés sur la période du besoin */
    public function __construct(public Besoin $besoin, public Quantite $nonCouvert, public EtatCouverture $etat) {}
}
