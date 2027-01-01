<?php

declare(strict_types=1);

// Story: US-009, US-016, US-053

namespace App\Projet\Domain;

/** Seuils d'alerte stockés en base (table `seuil`), modifiables sans redéploiement. */
interface SeuilsRepository
{
    public function echeanceNonFacturee(): SeuilsEcheance;

    /** Seuils en vigueur (la version la plus récente déjà valide de chaque seuil) des règles du moteur. */
    public function alertes(): SeuilsAlertes;

    /** Nombre maximal de besoins déclarés par projet (règle `besoins_par_projet`) ; 20 sans ligne en base. */
    public function plafondBesoins(): int;
}
