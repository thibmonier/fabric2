<?php

declare(strict_types=1);

// Story: US-055

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\EcheanceAVenir;
use App\Projet\Domain\ProchainesEcheancesRepository;
use App\Projet\Domain\TypeEcheance;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(ProchainesEcheancesRepository::class)]
final readonly class DbalProchainesEcheancesRepository implements ProchainesEcheancesRepository
{
    public function __construct(private Connection $connexion) {}

    public function jalonsEtFacturations(array $projetIds, \DateTimeImmutable $depuis, \DateTimeImmutable $avant, int $limite): array
    {
        if ([] === $projetIds) {
            return [];
        }
        // Une requête, sans sous-requête corrélée : deux lectures bornées par projet et fenêtre, réunies puis triées et limitées.
        $lignes = $this->connexion->fetchAllAssociative(
            "SELECT type, date, projet_id, projet_nom, libelle FROM (
                SELECT 'jalon' AS type, j.date_prevue AS date, j.projet_id, p.nom AS projet_nom, j.libelle
                FROM jalon j JOIN projet p ON p.id = j.projet_id
                WHERE j.projet_id IN (:projets) AND j.date_prevue >= :depuis AND j.date_prevue < :avant
                UNION ALL
                SELECT 'facturation', e.date_prevue, e.projet_id, p.nom, e.libelle
                FROM echeance e JOIN projet p ON p.id = e.projet_id
                WHERE e.projet_id IN (:projets) AND e.statut IN ('prevue', 'a_facturer') AND e.date_prevue >= :depuis AND e.date_prevue < :avant
            ) AS echeances
            ORDER BY date, CASE type WHEN 'jalon' THEN 0 ELSE 1 END, projet_nom, libelle
            LIMIT :limite",
            ['projets' => $projetIds, 'depuis' => $depuis->format('Y-m-d'), 'avant' => $avant->format('Y-m-d'), 'limite' => $limite],
            ['projets' => ArrayParameterType::STRING],
        );

        return array_map(static fn(array $l): EcheanceAVenir => new EcheanceAVenir(
            TypeEcheance::from(self::texte($l['type'])),
            new \DateTimeImmutable(self::texte($l['date'])),
            self::texte($l['projet_id']),
            self::texte($l['projet_nom']),
            self::texte($l['libelle']),
        ), $lignes);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
