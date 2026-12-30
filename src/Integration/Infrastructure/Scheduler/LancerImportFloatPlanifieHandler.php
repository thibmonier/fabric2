<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure\Scheduler;

use App\Integration\Application\LancerImportFloat;
use App\Integration\Application\LancerImportFloatHandler;
use App\Integration\Domain\ImportEnCours;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** Déclenchement du Scheduler : un import déjà en cours rend celui du jour inutile (pas de réessai ni de file « failed »). */
#[AsMessageHandler]
final readonly class LancerImportFloatPlanifieHandler
{
    public function __construct(private LancerImportFloatHandler $lancer) {}

    public function __invoke(LancerImportFloat $message): void
    {
        try {
            ($this->lancer)($message);
        } catch (ImportEnCours) {
            // Rien à faire : le prochain déclenchement reprendra.
        }
    }
}
