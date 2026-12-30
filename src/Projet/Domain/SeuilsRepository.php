<?php

declare(strict_types=1);

// Story: US-009, US-016

namespace App\Projet\Domain;

/** Seuils d'alerte stockés en base (table `seuil`), modifiables sans redéploiement. */
interface SeuilsRepository
{
    public function echeanceNonFacturee(): SeuilsEcheance;

    /** Seuils en vigueur (la version la plus récente déjà valide de chaque seuil) des règles du moteur. */
    public function alertes(): SeuilsAlertes;
}
