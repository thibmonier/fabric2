<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

/** Carnet de commandes de chaque mois : par projet sous contrat, le consommé et le reste à faire au dernier fait connu. */
final readonly class RequeteCarnet extends RequeteParMois
{
    private const string SQL = <<<'SQL'
        WITH mois AS (%s)
        SELECT m.rang, p.montant_contrat::text AS montant, COALESCE(f.consomme_jours, 0)::text AS consomme, f.raf_jours::text AS reste
        FROM mois m
        CROSS JOIN projet p
        LEFT JOIN LATERAL (
            SELECT consomme_jours, raf_jours FROM fait_quotidien_projet WHERE projet_id = p.id AND jour <= m.fin ORDER BY jour DESC LIMIT 1
        ) f ON TRUE
        WHERE p.montant_contrat IS NOT NULL AND (p.debut IS NULL OR p.debut <= m.fin)
        ORDER BY m.rang, p.id
        SQL;

    /** @return array<int, list<array<string, mixed>>> */
    public function lire(MoisSql $mois): array
    {
        return $this->parRang(self::SQL, $mois);
    }
}
