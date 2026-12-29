<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Domain;

/** Seuils d'alerte stockés en base (table `seuil`), modifiables sans redéploiement. */
interface SeuilsRepository
{
    public function echeanceNonFacturee(): SeuilsEcheance;
}
