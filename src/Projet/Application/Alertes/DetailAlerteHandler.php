<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\Alertes;

use App\Projet\Domain\AlerteInconnue;
use App\Projet\Domain\AlerteRepository;

/** Le droit PROJET_VOIR est exigé par l'appelant (voter) sur l'alerte renvoyée : refus par défaut. */
final readonly class DetailAlerteHandler
{
    public function __construct(private AlerteRepository $alertes) {}

    /** @throws AlerteInconnue */
    public function __invoke(string $id): AlerteExpliquee
    {
        $alerte = $this->alertes->trouver($id) ?? throw AlerteInconnue::pourId($id);

        return AlerteExpliquee::depuis($alerte);
    }
}
