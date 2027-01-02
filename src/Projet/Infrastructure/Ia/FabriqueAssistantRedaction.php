<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Infrastructure\Ia;

use App\Projet\Domain\Ia\AssistantPreparation;
use App\Projet\Domain\Ia\AssistantRedaction;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/** Un seul adaptateur actif : réel si la clé existe, simulé sinon (IAG-08). IA_ACTIVE coupe l'appel en amont, dans les handlers (synthèse et préparation du point, US-070) : le réel n'est donc jamais appelé sans clé ET fonction activée. */
final readonly class FabriqueAssistantRedaction
{
    public static function creer(#[\SensitiveParameter] string $cle, string $modele, LoggerInterface $journal = new NullLogger()): AssistantRedaction&AssistantPreparation
    {
        return '' === trim($cle) ? new AssistantRedactionSimule() : new AssistantRedactionAnthropic(trim($cle), $modele, null, $journal);
    }
}
