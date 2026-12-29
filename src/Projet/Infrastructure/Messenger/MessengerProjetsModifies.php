<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Infrastructure\Messenger;

use App\Projet\Application\EvaluerRegles\RecalculerProjetMessage;
use App\Shared\Application\ProjetsModifies;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Messenger\MessageBusInterface;

/** Un message asynchrone par projet : le recalcul d'un projet est atomique, l'échec de l'un n'arrête pas les autres. */
#[AsAlias(ProjetsModifies::class)]
final readonly class MessengerProjetsModifies implements ProjetsModifies
{
    public function __construct(private MessageBusInterface $bus, private Connection $connexion) {}

    public function projet(string $projetId): void
    {
        $this->bus->dispatch(new RecalculerProjetMessage($projetId));
    }

    public function tous(): void
    {
        foreach ($this->connexion->fetchFirstColumn('SELECT id FROM projet ORDER BY id') as $id) {
            \is_string($id) && $this->projet($id);
        }
    }
}
