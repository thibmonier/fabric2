<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\ResteAFaire;
use App\Projet\Domain\ResteAFaireRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(ResteAFaireRepository::class)]
final readonly class DoctrineResteAFaireRepository implements ResteAFaireRepository
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    public function identifiantSuivant(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function ajouter(ResteAFaire $saisie): void
    {
        $this->entityManager->persist($saisie);
        $this->entityManager->flush();
    }

    public function historique(string $lotId): array
    {
        /** @var list<ResteAFaire> */
        return $this->entityManager->createQueryBuilder()
            ->select('r')->from(ResteAFaire::class, 'r')
            ->where('r.lotId = :lot')->setParameter('lot', $lotId)
            ->orderBy('r.saisiLe', 'DESC')->addOrderBy('r.id', 'DESC')
            ->getQuery()->getResult();
    }

    public function derniereSaisieDuProjet(string $projetId): ?\DateTimeImmutable
    {
        if (!Uuid::isValid($projetId)) {
            return null;
        }
        $date = $this->entityManager->getConnection()->fetchOne(
            'SELECT MAX(r.saisi_le) FROM reste_a_faire r JOIN lot l ON l.id = r.lot_id WHERE l.projet_id = :projet',
            ['projet' => $projetId],
        );

        return \is_string($date) ? new \DateTimeImmutable($date) : null;
    }
}
