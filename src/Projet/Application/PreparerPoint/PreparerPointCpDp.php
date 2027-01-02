<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Application\PreparerPoint;

/** La demande de préparation du point d'un projet, par le profil connecté (le droit est exigé par l'appelant). */
final readonly class PreparerPointCpDp
{
    public function __construct(public string $profil, public string $projetId) {}
}
