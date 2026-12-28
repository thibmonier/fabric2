<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

/** Port d'écriture : applique un paquet de lignes valides par upsert sur (source, cle_source), en une transaction. */
interface EcritureDonnees
{
    /**
     * @param list<LigneImport> $lignes
     *
     * @return list<ProblemeLigne> les lignes qui n'ont pas pu être écrites (référence introuvable)
     */
    public function appliquer(Source $source, TypeObjet $type, array $lignes): array;
}
