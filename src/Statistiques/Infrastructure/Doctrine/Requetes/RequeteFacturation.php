<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

/** Échéances facturées ou encaissées de chaque mois, par date de facturation. */
final readonly class RequeteFacturation extends RequeteParMois
{
    private const string SQL = <<<'SQL'
        WITH mois AS (%s)
        SELECT m.rang, SUM(e.montant)::text AS facture
        FROM mois m JOIN echeance e ON e.date_facturation BETWEEN m.debut AND m.fin AND e.statut IN ('facturee', 'encaissee')
        GROUP BY m.rang
        SQL;

    /** @return array<mixed> le montant facturé de chaque mois qui en a un, par rang */
    public function lire(MoisSql $mois): array
    {
        return array_column($this->lignes(self::SQL, $mois), 'facture', 'rang');
    }
}
