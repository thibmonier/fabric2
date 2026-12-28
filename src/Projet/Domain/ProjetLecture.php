<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Domain;

use App\Shared\Domain\PerimetreProjets;

/** Port de lecture : le même pour l'écran et l'API. Le périmètre est appliqué dans la requête, jamais après coup. */
interface ProjetLecture
{
    /** @return list<ProjetConsomme> projets terminés compris */
    public function lister(PerimetreProjets $perimetre, ColonneTri $tri, bool $descendant): array;

    /** Sans filtre de périmètre : le droit PROJET_VOIR est vérifié par le voter sur le résultat. */
    public function trouver(string $id): ?ProjetConsomme;
}
