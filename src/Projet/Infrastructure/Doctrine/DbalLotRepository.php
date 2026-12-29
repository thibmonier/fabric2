<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\LotRepository;
use App\Projet\Domain\LotResume;
use App\Projet\Domain\LotsDuProjet;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(LotRepository::class)]
#[AsAlias(LotsDuProjet::class)]
final readonly class DbalLotRepository implements LotRepository, LotsDuProjet
{
    public function __construct(private Connection $connexion) {}

    public function projetIdDuLot(string $lotId): ?string
    {
        if (!Uuid::isValid($lotId)) {
            return null;
        }
        $projetId = $this->connexion->fetchOne('SELECT projet_id FROM lot WHERE id = :lot', ['lot' => $lotId]);

        return \is_string($projetId) ? $projetId : null;
    }

    public function lots(string $projetId): array
    {
        $lignes = $this->connexion->fetchAllAssociative('SELECT id, libelle FROM lot WHERE projet_id = :projet ORDER BY libelle, id', ['projet' => $projetId]);

        return array_map(static fn(array $ligne): LotResume => new LotResume(self::texte($ligne['id']), self::texte($ligne['libelle'])), $lignes);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
