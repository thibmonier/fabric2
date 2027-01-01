<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Application\Alertes;

use App\Projet\Domain\AlerteInconnue;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\AlerteVue;

/** Lève le report à la demande ; l'accusé est conservé. Le droit ALERTE_TRAITER est exigé par l'appelant. */
final readonly class LeverReportHandler
{
    private AlerteOuverte $ouverte;

    public function __construct(private AlerteRepository $alertes)
    {
        $this->ouverte = new AlerteOuverte($alertes);
    }

    /** @throws AlerteInconnue */
    public function __invoke(LeverReport $commande): AlerteVue
    {
        $alerte = $this->ouverte->trouver($commande->alerteId);
        $this->alertes->leverReport($alerte->id);

        return $this->ouverte->trouver($alerte->id);
    }
}
