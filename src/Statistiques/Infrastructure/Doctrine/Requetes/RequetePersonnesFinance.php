<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\FiltresFinance;
use Doctrine\DBAL\Connection;

/**
 * Personnes distinctes derrière le coût consommé des projets filtrés : la base du masquage des coûts (US-008), plus le filtre est étroit, plus il masque.
 * Une recherche par collaborateur (LATERAL ... LIMIT 1, index collaborateur/jour) au lieu d'un COUNT(DISTINCT) sur toutes les lignes de temps.
 */
final readonly class RequetePersonnesFinance
{
    private const string SQL = <<<'SQL'
        SELECT COUNT(*)
        FROM collaborateur c
        CROSS JOIN LATERAL (
            SELECT 1 FROM temps t
            JOIN projet p ON p.id = t.projet_id AND p.montant_contrat IS NOT NULL AND
        SQL . ' ' . FiltreProjets::SQL . <<<'SQL'

            WHERE t.collaborateur_id = c.id AND t.jour <= :jour
            LIMIT 1
        ) vu
        SQL;

    public function __construct(private Connection $connexion) {}

    public function lire(FiltresFinance $filtres, \DateTimeImmutable $jour): int
    {
        return Valeurs::entier($this->connexion->fetchOne(self::SQL, FiltreProjets::parametres($filtres) + ['jour' => $jour->format('Y-m-d')]));
    }
}
