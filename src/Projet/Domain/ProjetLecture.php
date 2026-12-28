<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Domain;

use App\Shared\Domain\PerimetreProjets;

/** Port de lecture : le même pour l'écran et l'API. Le périmètre est appliqué dans la requête, jamais après coup. */
interface ProjetLecture
{
    /**
     * @param ?string $recherche texte cherché dans le nom du projet et le nom du client (casse ignorée), sans caractère spécial
     *
     * @return list<ProjetConsomme> projets terminés compris ; le tri par dérive n'est pas celui de la base (nom en repli)
     */
    public function lister(PerimetreProjets $perimetre, ColonneTri $tri, bool $descendant, ?string $recherche = null): array;

    /** Sans filtre de périmètre : le droit PROJET_VOIR est vérifié par le voter sur le résultat. */
    public function trouver(string $id): ?ProjetConsomme;
}
