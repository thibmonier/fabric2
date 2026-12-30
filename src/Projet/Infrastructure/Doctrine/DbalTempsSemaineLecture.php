<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\TempsSemaineLecture;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Deux sommes par projet en une requête : temps du lundi au dimanche, jours affectés fermes de la semaine. */
#[AsAlias(TempsSemaineLecture::class)]
final readonly class DbalTempsSemaineLecture implements TempsSemaineLecture
{
    public function __construct(private Connection $connexion) {}

    public function parProjet(array $projetIds, \DateTimeImmutable $lundi): array
    {
        if ([] === $projetIds) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative(
            "SELECT p.id,
                    COALESCE((SELECT SUM(t.jours) FROM temps t WHERE t.projet_id = p.id AND t.jour BETWEEN :lundi AND :dimanche), 0) AS saisis,
                    COALESCE((SELECT SUM(a.jours) FROM affectation a WHERE a.projet_id = p.id AND a.semaine = :lundi AND a.nature = 'ferme'), 0) AS attendus
             FROM projet p WHERE p.id IN (:projets)",
            ['lundi' => $lundi->format('Y-m-d'), 'dimanche' => $lundi->modify('+6 days')->format('Y-m-d'), 'projets' => $projetIds],
            ['projets' => ArrayParameterType::STRING],
        );
        $resultat = [];
        foreach ($lignes as $ligne) {
            $resultat[self::texte($ligne['id'])] = ['saisis' => self::jours($ligne['saisis']), 'attendus' => self::jours($ligne['attendus'])];
        }

        return $resultat;
    }

    private static function texte(mixed $valeur): string
    {
        return \is_scalar($valeur) ? (string) $valeur : '';
    }

    private static function jours(mixed $valeur): string
    {
        return number_format(\is_numeric($valeur) ? (float) $valeur : 0.0, 2, '.', '');
    }
}
