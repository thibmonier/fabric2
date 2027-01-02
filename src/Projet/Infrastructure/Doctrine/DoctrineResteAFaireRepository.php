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

    public function dernieresDuProjet(string $projetId): array
    {
        if (!Uuid::isValid($projetId)) {
            return [];
        }
        // Une seule requête : DISTINCT ON garde la dernière saisie de chaque couple (lot, profil), index (lot_id, profil_code, saisi_le).
        $lignes = $this->entityManager->getConnection()->fetchAllAssociative(
            "SELECT DISTINCT ON (r.lot_id, COALESCE(r.profil_code, '')) r.id, r.lot_id, r.profil_code, r.jours::text AS jours, r.commentaire, r.saisi_par, r.saisi_le
             FROM reste_a_faire r JOIN lot l ON l.id = r.lot_id
             WHERE l.projet_id = :projet
             ORDER BY r.lot_id, COALESCE(r.profil_code, ''), r.saisi_le DESC, r.id DESC",
            ['projet' => $projetId],
        );

        return array_map(static fn(array $l): ResteAFaire => new ResteAFaire(
            self::texte($l['id']),
            self::texte($l['lot_id']),
            \is_string($l['profil_code']) ? $l['profil_code'] : null,
            self::texte($l['jours']),
            \is_string($l['commentaire']) ? $l['commentaire'] : null,
            self::texte($l['saisi_par']),
            new \DateTimeImmutable(self::texte($l['saisi_le'])),
        ), $lignes);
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

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
