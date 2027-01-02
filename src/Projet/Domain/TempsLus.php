<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Domain;

/** Ce que la lecture ramène pour une période : les temps par personne, lot et semaine, et les affectations fermes par personne et semaine. */
final readonly class TempsLus
{
    /**
     * @param list<LigneTemps>         $temps
     * @param list<AffectationSemaine> $affectationsFermes
     */
    public function __construct(public array $temps, public array $affectationsFermes) {}
}
