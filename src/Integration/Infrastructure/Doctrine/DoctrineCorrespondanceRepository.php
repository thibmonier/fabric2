<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Infrastructure\Doctrine;

use App\Integration\Domain\Correspondance;
use App\Integration\Domain\CorrespondanceRepository;
use App\Integration\Domain\Source;
use App\Integration\Domain\TypeObjet;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(CorrespondanceRepository::class)]
final readonly class DoctrineCorrespondanceRepository implements CorrespondanceRepository
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    public function prochaineIdentite(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function parCle(Source $source, TypeObjet $type, string $cleSource): ?Correspondance
    {
        return $this->entityManager->getRepository(Correspondance::class)->findOneBy(['source' => $source, 'typeObjet' => $type, 'cleSource' => $cleSource]);
    }

    public function enregistrer(Correspondance $correspondance): void
    {
        $this->entityManager->persist($correspondance);
        $this->entityManager->flush();
    }

    public function toutes(): array
    {
        return $this->entityManager->getRepository(Correspondance::class)->findBy([], ['typeObjet' => 'ASC', 'cleSource' => 'ASC']);
    }
}
