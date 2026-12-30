<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\TransactionProjet;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(TransactionProjet::class)]
final readonly class DbalTransactionProjet implements TransactionProjet
{
    public function __construct(private Connection $connexion) {}

    /**
     * @template T
     *
     * @param callable(): T $travail
     *
     * @return T
     */
    public function dans(callable $travail): mixed
    {
        /** @var T */
        return $this->connexion->transactional(static fn(): mixed => $travail());
    }
}
