<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\FiltresProjets;
use Doctrine\DBAL\Connection;

/** Personnes distinctes derrière le coût consommé des projets filtrés : la base du masquage des coûts (US-008), plus le filtre est étroit, plus il masque. Même technique que l'écran Finance (une recherche par collaborateur). */
final readonly class RequetePersonnesDashboard
{
    private const string SQL = <<<'SQL'
        SELECT COUNT(*)
        FROM collaborateur c
        CROSS JOIN LATERAL (
            SELECT 1 FROM temps t
            JOIN projet p ON p.id = t.projet_id
            LEFT JOIN LATERAL (
                SELECT sante_calculee FROM fait_quotidien_projet WHERE projet_id = p.id AND jour <= :jour AND sante_calculee IS NOT NULL ORDER BY jour DESC LIMIT 1
            ) s ON TRUE
            WHERE t.collaborateur_id = c.id AND t.jour <= :jour AND
        SQL . ' ' . FiltreProjetsDashboard::SQL . <<<'SQL'

            LIMIT 1
        ) vu
        SQL;

    public function __construct(private Connection $connexion) {}

    public function lire(FiltresProjets $filtres, \DateTimeImmutable $jour): int
    {
        return Valeurs::entier($this->connexion->fetchOne(self::SQL, FiltreProjetsDashboard::parametres($filtres, $jour)));
    }
}
