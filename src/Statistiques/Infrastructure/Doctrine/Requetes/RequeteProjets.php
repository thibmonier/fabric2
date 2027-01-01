<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

/** Projets valorisés de chaque mois : montant du contrat, budget en jours, jours facturables et coût de ces jours (nul si un tarif manque). */
final readonly class RequeteProjets extends RequeteParMois
{
    private const string SQL = <<<'SQL'
        WITH mois AS (%s)
        SELECT m.rang, p.montant_contrat::text AS montant, b.budget::text AS budget, SUM(t.jours)::text AS jours,
               CASE WHEN COUNT(*) FILTER (WHERE tarif.cout_journalier IS NULL) = 0 THEN ROUND(SUM(t.jours * tarif.cout_journalier), 2)::text END AS cout
        FROM mois m
        JOIN temps t ON t.jour BETWEEN m.debut AND m.fin AND t.facturable
        JOIN projet p ON p.id = t.projet_id AND p.montant_contrat IS NOT NULL
        JOIN (SELECT projet_id, SUM(budget_jours) AS budget FROM lot GROUP BY projet_id) b ON b.projet_id = p.id AND b.budget > 0
        JOIN collaborateur c ON c.id = t.collaborateur_id
        LEFT JOIN LATERAL (
            SELECT cp.cout_journalier FROM cout_profil cp WHERE cp.profil_code = c.profil_code AND cp.valable_du <= t.jour ORDER BY cp.valable_du DESC LIMIT 1
        ) tarif ON TRUE
        GROUP BY m.rang, p.id, p.montant_contrat, b.budget
        ORDER BY m.rang, p.id
        SQL;

    /** @return array<int, list<array<string, mixed>>> */
    public function lire(MoisSql $mois): array
    {
        return $this->parRang(self::SQL, $mois);
    }
}
