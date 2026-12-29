<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Doctrine;

use App\Integration\Domain\Source;
use App\Integration\Domain\SourceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(SourceRepository::class)]
final readonly class DoctrineSourceRepository implements SourceRepository
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    public function parCode(string $code): ?Source
    {
        return $this->entityManager->getRepository(Source::class)->findOneBy(['code' => $code]);
    }

    public function toutes(): array
    {
        return $this->entityManager->getRepository(Source::class)->findBy([], ['code' => 'ASC']);
    }
}
