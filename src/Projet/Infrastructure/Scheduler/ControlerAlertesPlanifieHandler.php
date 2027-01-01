<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Infrastructure\Scheduler;

use App\Projet\Application\ControlerAlertes\ControlerAlertes;
use App\Projet\Application\ControlerAlertes\ControlerAlertesHandler;
use App\Projet\Application\ControlerAlertes\EtatControleAlertesHandler;
use App\Projet\Domain\JournalAlertes;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** Déclenchement du Scheduler (journalise le retard du contrôle précédent, puis contrôle) : les échecs par projet sont comptés dans le contrôle, aucune exception n'en sort. */
#[AsMessageHandler]
final readonly class ControlerAlertesPlanifieHandler
{
    public function __construct(private ControlerAlertesHandler $controler, private EtatControleAlertesHandler $etat, private JournalAlertes $journal) {}

    public function __invoke(ControlerAlertes $message): void
    {
        // Le retard est constaté avant le contrôle : au plus une ligne de journal par déclenchement (horaire), jamais une par affichage.
        $etat = ($this->etat)();
        if ($etat->enRetard) {
            $this->journal->controleEnRetard($etat->heuresDeRetard);
        }
        ($this->controler)();
    }
}
