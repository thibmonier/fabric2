<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/** Prochain jalon de chaque projet demandé, à partir d'un jour (le lundi de la semaine en cours, comme le point hebdomadaire) : une requête pour tous, index (projet, date). */
final readonly class RequeteProchainsJalons
{
    public function __construct(private Connection $connexion) {}

    /**
     * @param list<string> $projetIds
     *
     * @return array<string, \DateTimeImmutable> projet => date prévue ; un projet sans jalon à venir est absent
     */
    public function lire(array $projetIds, \DateTimeImmutable $depuis): array
    {
        if ([] === $projetIds) {
            return [];
        }
        /** @var array<string, string> $dates */
        $dates = $this->connexion->fetchAllKeyValue(
            'SELECT DISTINCT ON (projet_id) projet_id::text, date_prevue::text FROM jalon WHERE projet_id IN (:ids) AND date_prevue >= :depuis ORDER BY projet_id, date_prevue',
            ['ids' => $projetIds, 'depuis' => $depuis->format('Y-m-d')],
            ['ids' => ArrayParameterType::STRING],
        );

        return array_map(static fn(string $date): \DateTimeImmutable => new \DateTimeImmutable($date), $dates);
    }
}
