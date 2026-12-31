<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

/** Temps, congés et affectations de chaque mois : jours facturés, personnes, congés, jours affectés, disponible et disponible des semaines staffées. */
final readonly class RequeteStaffing extends RequeteParMois
{
    private const string SQL = <<<'SQL'
        WITH mois AS (%s),
        temps_mois AS (
            SELECT m.rang, SUM(t.jours) FILTER (WHERE t.facturable) AS facturables, COUNT(DISTINCT t.collaborateur_id) AS personnes
            FROM mois m JOIN temps t ON t.jour BETWEEN m.debut AND m.fin GROUP BY m.rang
        ), conges AS (
            SELECT m.rang, SUM(a.jours) AS jours
            FROM mois m JOIN absence a ON a.semaine BETWEEN m.debut AND m.fin JOIN collaborateur c ON c.id = a.collaborateur_id AND c.facturable GROUP BY m.rang
        ), affectes AS (
            SELECT m.rang, SUM(a.jours) AS jours, COUNT(DISTINCT a.semaine) AS semaines
            FROM mois m JOIN affectation a ON a.semaine BETWEEN m.debut AND m.fin JOIN collaborateur c ON c.id = a.collaborateur_id AND c.facturable GROUP BY m.rang
        ), semaines_staffees AS (
            SELECT DISTINCT semaine FROM affectation
        ), conges_staffes AS (
            SELECT m.rang, SUM(b.jours) AS jours
            FROM mois m JOIN absence b ON b.semaine BETWEEN m.debut AND m.fin JOIN collaborateur c ON c.id = b.collaborateur_id AND c.facturable
            JOIN semaines_staffees s ON s.semaine = b.semaine
            GROUP BY m.rang
        ), facturables AS (SELECT COUNT(*) AS n, COALESCE(SUM(capacite_hebdo_jours), 0) AS capacite FROM collaborateur WHERE facturable)
        SELECT m.rang, t.facturables::text AS jours_facturables, COALESCE(t.personnes, 0) AS personnes, COALESCE(c.jours, 0)::text AS conges, a.jours::text AS affectes,
               CASE WHEN f.n > 0 THEN (f.n * m.ouvres - COALESCE(c.jours, 0))::text END AS disponible,
               CASE WHEN a.semaines > 0 THEN (f.capacite * a.semaines - COALESCE(cs.jours, 0))::text END AS disponible_staffe
        FROM mois m CROSS JOIN facturables f
        LEFT JOIN temps_mois t ON t.rang = m.rang LEFT JOIN conges c ON c.rang = m.rang LEFT JOIN affectes a ON a.rang = m.rang LEFT JOIN conges_staffes cs ON cs.rang = m.rang
        SQL;

    /** @return list<array<string, mixed>> une ligne par mois, par rang */
    public function lire(MoisSql $mois): array
    {
        return $this->lignes(self::SQL, $mois);
    }
}
