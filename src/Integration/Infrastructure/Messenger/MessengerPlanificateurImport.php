<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Messenger;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\PlanificateurImport;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsAlias(PlanificateurImport::class)]
final readonly class MessengerPlanificateurImport implements PlanificateurImport
{
    public function __construct(private MessageBusInterface $bus) {}

    // Le routage (config/packages/messenger.yaml) envoie ImporterLot vers le transport « async » (Doctrine).
    public function planifier(ImporterLot $message): void
    {
        $this->bus->dispatch($message);
    }
}
