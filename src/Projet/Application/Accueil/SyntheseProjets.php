<?php

declare(strict_types=1);

// Story: US-035

namespace App\Projet\Application\Accueil;

use App\Projet\Application\ListerProjets\ProjetListe;
use App\Statistiques\Application\AgregatsProjets;

/** Ce que les accueils montrent : les projets du périmètre (triés par dérive) et leurs agrégats de dérive et de marge. */
final readonly class SyntheseProjets
{
    /** @param list<ProjetListe> $projets */
    public function __construct(public array $projets, public AgregatsProjets $agregats) {}
}
