<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\FiltresFinance;

/**
 * Échéancier signé de chaque mois, filtré par client et type : facturé (par date de facturation) et reste à facturer (par date prévue, mois entier même en cours).
 * Une échéance non facturée dont la date est passée reste dans son mois : elle est « à facturer », en retard.
 */
final readonly class RequeteEcheancierFinance extends RequeteParMois
{
    private const string SQL = <<<'SQL'
        WITH mois AS (%s)
        SELECT m.rang,
               SUM(e.montant) FILTER (WHERE e.statut IN ('facturee', 'encaissee'))::text AS facture,
               SUM(e.montant) FILTER (WHERE e.statut IN ('prevue', 'a_facturer'))::text AS a_facturer
        FROM mois m
        JOIN echeance e ON (e.statut IN ('facturee', 'encaissee') AND e.date_facturation BETWEEN m.debut AND m.fin)
                        OR (e.statut IN ('prevue', 'a_facturer') AND e.date_prevue >= m.debut AND e.date_prevue < m.debut + INTERVAL '1 month')
        JOIN projet p ON p.id = e.projet_id AND
        SQL . ' ' . FiltreProjets::SQL . <<<'SQL'

        GROUP BY m.rang
        SQL;

    /** @return array<int, array<string, mixed>> la ligne de chaque mois qui a une échéance, par rang */
    public function lire(MoisSql $mois, FiltresFinance $filtres): array
    {
        $lignes = [];
        foreach ($this->lignes(self::SQL, $mois, FiltreProjets::parametres($filtres)) as $ligne) {
            $lignes[Valeurs::entier($ligne['rang'])] = $ligne;
        }

        return $lignes;
    }
}
