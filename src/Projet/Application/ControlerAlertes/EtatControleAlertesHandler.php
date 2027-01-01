<?php

declare(strict_types=1);

// Story: US-055, US-056

namespace App\Projet\Application\ControlerAlertes;

use App\Projet\Domain\ControleEnRetard;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Shared\Domain\Horloge;

/** Lecture partagée par le bandeau de l'administrateur, l'accueil et l'API. Le droit de lecture est exigé par l'appelant ; la lecture ne journalise jamais (le retard l'est par la tâche planifiée). */
final readonly class EtatControleAlertesHandler
{
    public function __construct(private ControlesAlertesRepository $controles, private Horloge $horloge) {}

    public function __invoke(): EtatControleAlertes
    {
        $maintenant = $this->horloge->maintenant();
        $reussi = $this->controles->dernierReussi()?->termineLe;
        $enRetard = ControleEnRetard::constate($reussi, $maintenant);
        $heures = null === $reussi ? null : ControleEnRetard::heuresDepuis($reussi, $maintenant);

        return new EtatControleAlertes($this->controles->dernier(), $enRetard, $enRetard ? $heures : null);
    }
}
