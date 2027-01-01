<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\FacturesAEmettre;
use App\Statistiques\Domain\FiltresFinance;
use Doctrine\DBAL\Connection;

/**
 * Factures à émettre : les échéances non facturées (mêmes statuts que le retard de facturation, US-039), passées ou à venir, filtrées par client et type,
 * par date prévue croissante ; une seule requête, le nombre et le total portent sur toutes les échéances grâce aux fenêtres, les lignes sur les cinq premières.
 */
final readonly class RequeteAEmettreFinance
{
    private const string SQL = <<<'SQL'
        SELECT p.nom AS projet, e.date_prevue::text AS date_prevue, e.montant::text AS montant, (:jour::date - e.date_prevue) AS jours,
               COUNT(*) OVER () AS nombre, SUM(e.montant) OVER ()::text AS total
        FROM echeance e
        JOIN projet p ON p.id = e.projet_id AND
        SQL . ' ' . FiltreProjets::SQL . <<<'SQL'

        WHERE e.statut IN ('prevue', 'a_facturer')
        ORDER BY e.date_prevue, e.id
        LIMIT :limite
        SQL;

    public function __construct(private Connection $connexion) {}

    /** @return list<array<string, mixed>> */
    public function lire(FiltresFinance $filtres, \DateTimeImmutable $jour): array
    {
        return $this->connexion->fetchAllAssociative(self::SQL, FiltreProjets::parametres($filtres) + ['jour' => $jour->format('Y-m-d'), 'limite' => FacturesAEmettre::LIMITE]);
    }
}
