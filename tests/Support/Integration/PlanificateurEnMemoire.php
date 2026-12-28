<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\PlanificateurImport;

final class PlanificateurEnMemoire implements PlanificateurImport
{
    /** @var list<ImporterLot> */
    public array $messages = [];

    public function planifier(ImporterLot $message): void
    {
        $this->messages[] = $message;
    }
}
