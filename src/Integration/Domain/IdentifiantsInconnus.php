<?php

declare(strict_types=1);

// Story: US-038

namespace App\Integration\Domain;

/** Lecture des anomalies « identifiant inconnu » encore ouvertes, regroupées par clé (une ligne par clé à rattacher). */
interface IdentifiantsInconnus
{
    /** @return list<IdentifiantInconnu> sans ceux qu'une correspondance couvre déjà, par source, type puis clé */
    public function ouverts(int $limite): array;
}
