<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\FiltresFinance;
use Doctrine\DBAL\Connection;

/**
 * Projets sous contrat, une ligne chacun, filtrés par client et type : contrat, budget, dernier fait connu, coût du consommé au tarif du profil, et sur la période
 * les jours facturables et le facturé. Le temps est agrégé une seule fois par projet, collaborateur et jour, avant de chercher le tarif (une recherche par groupe, pas par ligne de temps) ; chaque famille est agrégée une fois par projet puis jointe : aucune sous-requête corrélée dans le SELECT.
 */
final readonly class RequeteProjetsFinance
{
    private const string SQL = <<<'SQL'
        SELECT p.id::text AS id, p.nom, cl.nom AS client, p.montant_contrat::text AS montant, p.cout_prevu::text AS cout_prevu, COALESCE(p.achats, 0)::text AS achats,
               COALESCE(b.budget, 0)::text AS budget, COALESCE(f.consomme_jours, 0)::text AS consomme, f.raf_jours::text AS reste,
               CASE WHEN COALESCE(c.sans_tarif, 0) = 0 THEN COALESCE(c.cout, 0)::text END AS cout_consomme,
               COALESCE(c.jours_periode, 0)::text AS jours_periode, e.facture::text AS facture, s.sante_calculee AS sante
        FROM projet p
        JOIN client cl ON cl.id = p.client_id
        LEFT JOIN (SELECT projet_id, SUM(budget_jours) AS budget FROM lot GROUP BY projet_id) b ON b.projet_id = p.id
        LEFT JOIN LATERAL (
            SELECT consomme_jours, raf_jours FROM fait_quotidien_projet WHERE projet_id = p.id AND jour <= :jour ORDER BY jour DESC LIMIT 1
        ) f ON TRUE
        -- Même lecture de la santé que le dashboard Projets : le dernier calcul connu, un fait plus récent sans santé ne l'efface pas.
        LEFT JOIN LATERAL (
            SELECT sante_calculee FROM fait_quotidien_projet WHERE projet_id = p.id AND jour <= :jour AND sante_calculee IS NOT NULL ORDER BY jour DESC LIMIT 1
        ) s ON TRUE
        LEFT JOIN (
            SELECT g.projet_id, COUNT(*) FILTER (WHERE tarif.cout_journalier IS NULL) AS sans_tarif, ROUND(SUM(g.jours * tarif.cout_journalier), 2) AS cout,
                   SUM(g.jours_periode) AS jours_periode
            FROM (
                SELECT t.projet_id, t.collaborateur_id, t.jour, SUM(t.jours) AS jours, SUM(t.jours) FILTER (WHERE t.facturable AND t.jour >= :debut) AS jours_periode
                FROM temps t
                WHERE t.jour <= :jour
                GROUP BY t.projet_id, t.collaborateur_id, t.jour
            ) g
            JOIN collaborateur c ON c.id = g.collaborateur_id
            LEFT JOIN LATERAL (
                SELECT cp.cout_journalier FROM cout_profil cp WHERE cp.profil_code = c.profil_code AND cp.valable_du <= g.jour ORDER BY cp.valable_du DESC LIMIT 1
            ) tarif ON TRUE
            GROUP BY g.projet_id
        ) c ON c.projet_id = p.id
        LEFT JOIN (
            SELECT projet_id, SUM(montant) AS facture FROM echeance
            WHERE statut IN ('facturee', 'encaissee') AND date_facturation BETWEEN :debut AND :jour
            GROUP BY projet_id
        ) e ON e.projet_id = p.id
        WHERE p.montant_contrat IS NOT NULL AND
        SQL . ' ' . FiltreProjets::SQL . <<<'SQL'

        ORDER BY p.nom, p.id
        SQL;

    public function __construct(private Connection $connexion) {}

    /** @return list<array<string, mixed>> */
    public function lire(FiltresFinance $filtres, \DateTimeImmutable $debut, \DateTimeImmutable $jour): array
    {
        return $this->connexion->fetchAllAssociative(self::SQL, FiltreProjets::parametres($filtres) + ['debut' => $debut->format('Y-m-d'), 'jour' => $jour->format('Y-m-d')]);
    }
}
