<?php

declare(strict_types=1);

// Story: US-044

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

/** Montant des échéances prévues dans chaque mois entier (par date prévue, quel que soit leur statut), pour « prévu au mois » ; un mois sans échéance n'a pas de ligne. */
final readonly class RequetePrevu extends RequeteParMois
{
    private const string SQL = <<<'SQL'
        WITH mois AS (%s)
        SELECT m.rang, SUM(e.montant)::text AS prevu
        FROM mois m JOIN echeance e ON e.date_prevue BETWEEN m.debut AND (m.debut + INTERVAL '1 month - 1 day')::date
        GROUP BY m.rang
        SQL;

    /** @return array<mixed> le montant prévu de chaque mois qui en a un, par rang */
    public function lire(MoisSql $mois): array
    {
        return array_column($this->lignes(self::SQL, $mois), 'prevu', 'rang');
    }
}
