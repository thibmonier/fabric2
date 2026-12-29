<?php

declare(strict_types=1);

// Story: US-005

namespace App\Integration\Infrastructure\Doctrine;

use App\Integration\Domain\Transaction;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(Transaction::class)]
final readonly class DoctrineTransaction implements Transaction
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
