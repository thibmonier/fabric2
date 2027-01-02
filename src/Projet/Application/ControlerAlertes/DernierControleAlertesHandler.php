<?php

declare(strict_types=1);

// Story: US-055

namespace App\Projet\Application\ControlerAlertes;

use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ControlesAlertesRepository;

/** Le dernier contrôle des alertes (tout résultat), pour l'accueil du chef de projet et du directeur ; nul si aucun n'a jamais eu lieu (jamais une date inventée). Ne journalise rien : la surveillance est celle d'EtatControleAlertesHandler. */
final readonly class DernierControleAlertesHandler
{
    public function __construct(private ControlesAlertesRepository $controles) {}

    public function __invoke(): ?ControleAlertes
    {
        return $this->controles->dernier();
    }
}
