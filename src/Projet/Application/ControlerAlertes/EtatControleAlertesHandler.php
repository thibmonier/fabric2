<?php

declare(strict_types=1);

// Story: US-055, US-056

namespace App\Projet\Application\ControlerAlertes;

use App\Projet\Domain\ControleEnRetard;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Projet\Domain\JournalAlertes;
use App\Shared\Domain\Horloge;

/** Lecture partagée par le bandeau de l'administrateur, l'accueil et l'API. Le droit de lecture est exigé par l'appelant. */
final readonly class EtatControleAlertesHandler
{
    public function __construct(private ControlesAlertesRepository $controles, private Horloge $horloge, private JournalAlertes $journal) {}

    public function __invoke(): EtatControleAlertes
    {
        $maintenant = $this->horloge->maintenant();
        $reussi = $this->controles->dernierReussi()?->termineLe;
        $enRetard = ControleEnRetard::constate($reussi, $maintenant);
        $heures = null === $reussi ? null : ControleEnRetard::heuresDepuis($reussi, $maintenant);
        $enRetard && $this->journal->controleEnRetard($heures);

        return new EtatControleAlertes($this->controles->dernier(), $enRetard, $enRetard ? $heures : null);
    }
}
