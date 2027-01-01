<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\FiltresProjets;
use Doctrine\DBAL\Connection;

/**
 * Projets actifs du dashboard, une ligne chacun : contrat, budget (révisé sinon lots), dernier fait connu (consommé, reste à faire, santé) et coût du consommé au tarif du profil.
 * Le temps est agrégé une seule fois par collaborateur et jour, pour les seuls projets retenus, avant de chercher le tarif ; chaque famille est agrégée une fois par projet puis jointe : aucune sous-requête corrélée dans le SELECT.
 */
final readonly class RequeteProjetsDashboard
{
    public const string SQL = <<<'SQL'
        SELECT p.id::text AS id, p.nom, cl.nom AS client, p.chef_projet_code AS chef, p.type, p.montant_contrat::text AS montant, p.cout_prevu::text AS cout_prevu, COALESCE(p.achats, 0)::text AS achats,
               COALESCE(p.budget_jours_revise, b.budget, 0)::text AS budget, COALESCE(f.consomme_jours, 0)::text AS consomme, f.raf_jours::text AS reste, s.sante_calculee AS sante,
               CASE WHEN COALESCE(c.sans_tarif, 0) = 0 THEN COALESCE(c.cout, 0)::text END AS cout_consomme
        FROM projet p
        JOIN client cl ON cl.id = p.client_id
        LEFT JOIN (SELECT projet_id, SUM(budget_jours) AS budget FROM lot GROUP BY projet_id) b ON b.projet_id = p.id
        LEFT JOIN LATERAL (
            SELECT consomme_jours, raf_jours FROM fait_quotidien_projet WHERE projet_id = p.id AND jour <= :jour ORDER BY jour DESC LIMIT 1
        ) f ON TRUE
        -- La santé est le dernier calcul de santé, comme l'accueil et la liste (DbalSanteProjets) : un fait plus récent sans santé ne l'efface pas.
        LEFT JOIN LATERAL (
            SELECT sante_calculee FROM fait_quotidien_projet WHERE projet_id = p.id AND jour <= :jour AND sante_calculee IS NOT NULL ORDER BY jour DESC LIMIT 1
        ) s ON TRUE
        -- LATERAL : le temps n'est lu que pour les projets que les filtres retiennent (index temps_projet_jour_idx), jamais toute la table.
        LEFT JOIN LATERAL (
            SELECT COUNT(*) FILTER (WHERE tarif.cout_journalier IS NULL) AS sans_tarif, ROUND(SUM(g.jours * tarif.cout_journalier), 2) AS cout
            FROM (
                SELECT t.collaborateur_id, t.jour, SUM(t.jours) AS jours
                FROM temps t
                WHERE t.projet_id = p.id AND t.jour <= :jour
                GROUP BY t.collaborateur_id, t.jour
            ) g
            JOIN collaborateur col ON col.id = g.collaborateur_id
            LEFT JOIN LATERAL (
                SELECT cp.cout_journalier FROM cout_profil cp WHERE cp.profil_code = col.profil_code AND cp.valable_du <= g.jour ORDER BY cp.valable_du DESC LIMIT 1
            ) tarif ON TRUE
        ) c ON TRUE
        WHERE
        SQL . ' ' . FiltreProjetsDashboard::SQL . <<<'SQL'

        ORDER BY p.nom, p.id
        SQL;

    public function __construct(private Connection $connexion) {}

    /** @return list<array<string, mixed>> */
    public function lire(FiltresProjets $filtres, \DateTimeImmutable $jour): array
    {
        return $this->connexion->fetchAllAssociative(self::SQL, FiltreProjetsDashboard::parametres($filtres, $jour));
    }
}
