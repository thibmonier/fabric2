<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Application\Alertes;

use App\Projet\Domain\AlerteInconnue;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\AlerteVue;
use App\Shared\Domain\Horloge;

/** Le droit ALERTE_TRAITER est exigé par l'appelant sur l'alerte résolue par son identifiant. Idempotent : le premier accusé est conservé. */
final readonly class AccuserAlerteHandler
{
    private AlerteOuverte $ouverte;

    public function __construct(private AlerteRepository $alertes, private Horloge $horloge)
    {
        $this->ouverte = new AlerteOuverte($alertes);
    }

    /** @throws AlerteInconnue */
    public function __invoke(AccuserAlerte $commande): AlerteVue
    {
        $alerte = $this->ouverte->trouver($commande->alerteId);
        $this->alertes->accuser($alerte->id, $commande->par, $this->horloge->maintenant());

        return $this->ouverte->trouver($alerte->id);
    }
}
