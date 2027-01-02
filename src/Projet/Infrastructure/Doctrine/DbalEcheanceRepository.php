<?php

declare(strict_types=1);

// Story: US-009, US-039

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\Echeance;
use App\Projet\Domain\EcheanceRepository;
use App\Projet\Domain\StatutEcheance;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

#[AsAlias(EcheanceRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'echeance'])]
final readonly class DbalEcheanceRepository implements EcheanceRepository
{
    public function __construct(private Connection $connexion) {}

    public function parProjet(string $projetId): array
    {
        if (!Uuid::isValid($projetId)) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT id, projet_id, libelle, date_prevue, montant::text AS montant, statut, date_facturation FROM echeance WHERE projet_id = :projet ORDER BY date_prevue, libelle, id',
            ['projet' => $projetId],
        );

        return array_map(static fn(array $l): Echeance => new Echeance(
            self::texte($l['id']),
            self::texte($l['projet_id']),
            self::texte($l['libelle']),
            new \DateTimeImmutable(self::texte($l['date_prevue'])),
            self::texte($l['montant']),
            StatutEcheance::from(self::texte($l['statut'])),
            \is_string($l['date_facturation']) ? new \DateTimeImmutable($l['date_facturation']) : null,
        ), $lignes);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
