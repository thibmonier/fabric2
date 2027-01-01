<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\FiltresFinance;

/**
 * Projets valorisés de chaque mois de la période (montant, budget en jours, jours facturables) : base du CA produit, filtrés par client et type.
 * Les jours sont agrégés par projet dans chaque mois (LATERAL sur l'index de `temps.jour`) avant la jointure aux projets : jamais une jointure ligne de temps × mois.
 */
final readonly class RequeteProduitFinance extends RequeteParMois
{
    private const string SQL = <<<'SQL'
        WITH mois AS (%s)
        SELECT m.rang, p.montant_contrat::text AS montant, b.budget::text AS budget, s.jours::text AS jours
        FROM mois m
        CROSS JOIN LATERAL (
            SELECT t.projet_id, SUM(t.jours) AS jours FROM temps t WHERE t.jour BETWEEN m.debut AND m.fin AND t.facturable GROUP BY t.projet_id
        ) s
        JOIN projet p ON p.id = s.projet_id AND p.montant_contrat IS NOT NULL AND
        SQL . ' ' . FiltreProjets::SQL . <<<'SQL'

        JOIN (SELECT projet_id, SUM(budget_jours) AS budget FROM lot GROUP BY projet_id) b ON b.projet_id = p.id AND b.budget > 0
        ORDER BY m.rang, p.id
        SQL;

    /** @return array<int, list<array<string, mixed>>> */
    public function lire(MoisSql $mois, FiltresFinance $filtres): array
    {
        return $this->parRang(self::SQL, $mois, FiltreProjets::parametres($filtres));
    }
}
