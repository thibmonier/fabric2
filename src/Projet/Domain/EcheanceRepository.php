<?php

declare(strict_types=1);

// Story: US-009, US-039

namespace App\Projet\Domain;

/** Port de lecture des échéances ; le droit PROJET_VOIR est exigé par l'appelant. */
interface EcheanceRepository
{
    /** @return list<Echeance> triées par date prévue */
    public function parProjet(string $projetId): array;
}
