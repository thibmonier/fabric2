<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Infrastructure\Journal;

use App\Projet\Domain\JournalAlertes;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(JournalAlertes::class)]
final readonly class JournalAlertesPsr implements JournalAlertes
{
    public function __construct(private LoggerInterface $logger) {}

    public function santeNonEnregistree(string $projetId): void
    {
        $this->logger->warning('Santé calculée non enregistrée : aucun fait du jour.', ['projet' => $projetId]);
    }

    public function evaluationEnEchec(string $projetId, string $exception): void
    {
        $this->logger->error('Évaluation des alertes en échec.', ['projet' => $projetId, 'exception' => $exception]);
    }

    public function controleEnRetard(?int $heures): void
    {
        null === $heures
            ? $this->logger->critical('Aucun contrôle des alertes réussi enregistré.')
            : $this->logger->critical(\sprintf('Aucun contrôle des alertes réussi depuis %d h.', $heures), ['heures' => $heures]);
    }
}
