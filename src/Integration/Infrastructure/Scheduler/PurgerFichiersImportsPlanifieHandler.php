<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Infrastructure\Scheduler;

use App\Integration\Application\PurgerFichiersImports;
use App\Integration\Application\PurgerFichiersImportsHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** Déclenchement du Scheduler : la purge des fichiers bruts de plus de 7 jours. */
#[AsMessageHandler]
final readonly class PurgerFichiersImportsPlanifieHandler
{
    public function __construct(private PurgerFichiersImportsHandler $purger) {}

    public function __invoke(PurgerFichiersImports $message): void
    {
        ($this->purger)();
    }
}
