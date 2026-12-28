<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Application;

/** Port : confie un import à la file de traitement (Messenger en infrastructure). */
interface PlanificateurImport
{
    public function planifier(ImporterLot $message): void;
}
