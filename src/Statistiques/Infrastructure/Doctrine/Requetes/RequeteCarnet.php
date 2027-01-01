<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

/** Carnet de commandes de chaque mois : par projet sous contrat, le consommé et le reste à faire au dernier fait connu (dernier jour par projet et par mois en une agrégation, clé primaire (projet_id, jour) pour la relecture ; ni LATERAL ni sous-requête par ligne). */
final readonly class RequeteCarnet extends RequeteParMois
{
    private const string SQL = <<<'SQL'
        WITH mois AS (%s),
        dernier AS (
            SELECT m.rang, f.projet_id, MAX(f.jour) AS jour
            FROM mois m JOIN fait_quotidien_projet f ON f.jour <= m.fin
            GROUP BY m.rang, f.projet_id
        )
        SELECT m.rang, p.montant_contrat::text AS montant, COALESCE(f.consomme_jours, 0)::text AS consomme, f.raf_jours::text AS reste
        FROM mois m
        CROSS JOIN projet p
        LEFT JOIN dernier d ON d.rang = m.rang AND d.projet_id = p.id
        LEFT JOIN fait_quotidien_projet f ON f.projet_id = d.projet_id AND f.jour = d.jour
        WHERE p.montant_contrat IS NOT NULL AND (p.debut IS NULL OR p.debut <= m.fin)
        ORDER BY m.rang, p.id
        SQL;

    /** @return array<int, list<array<string, mixed>>> */
    public function lire(MoisSql $mois): array
    {
        return $this->parRang(self::SQL, $mois);
    }
}
