<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Application\Alertes;

/** Commande : accuser réception d'une alerte ouverte, au nom du chef de projet connecté. */
final readonly class AccuserAlerte
{
    public function __construct(public string $alerteId, public string $par) {}
}
