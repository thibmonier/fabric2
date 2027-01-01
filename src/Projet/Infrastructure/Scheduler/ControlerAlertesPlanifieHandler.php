<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Infrastructure\Scheduler;

use App\Projet\Application\ControlerAlertes\ControlerAlertes;
use App\Projet\Application\ControlerAlertes\ControlerAlertesHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** Déclenchement du Scheduler : les échecs par projet sont comptés dans le contrôle, aucune exception n'en sort. */
#[AsMessageHandler]
final readonly class ControlerAlertesPlanifieHandler
{
    public function __construct(private ControlerAlertesHandler $controler) {}

    public function __invoke(ControlerAlertes $message): void
    {
        ($this->controler)();
    }
}
