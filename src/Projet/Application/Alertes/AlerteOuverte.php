<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Application\Alertes;

use App\Projet\Domain\AlerteInconnue;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\AlerteVue;

/** Retrouve l'alerte à traiter : une alerte inconnue ou déjà close n'existe plus pour le métier. Le droit est exigé par l'appelant (ALERTE_TRAITER) avant le handler. */
final readonly class AlerteOuverte
{
    public function __construct(private AlerteRepository $alertes) {}

    /** @throws AlerteInconnue */
    public function trouver(string $id): AlerteVue
    {
        $alerte = $this->alertes->trouver($id);

        return null === $alerte || null !== $alerte->closeLe ? throw AlerteInconnue::pourId($id) : $alerte;
    }
}
