<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\FiltresFinance;
use Doctrine\DBAL\Connection;

/** Échéances non facturées dont la date prévue est passée, filtrées par client et type : leur nombre, leur total et la plus ancienne (une seule ligne, fenêtres sur tout le résultat). */
final readonly class RequeteRetardFinance
{
    private const string SQL = <<<'SQL'
        SELECT p.id::text AS projet_id, p.nom AS projet, e.libelle, (:jour::date - e.date_prevue) AS jours, COUNT(*) OVER () AS echeances, SUM(e.montant) OVER ()::text AS montant
        FROM echeance e
        JOIN projet p ON p.id = e.projet_id AND
        SQL . ' ' . FiltreProjets::SQL . <<<'SQL'

        WHERE e.statut IN ('prevue', 'a_facturer') AND e.date_prevue < :jour
        ORDER BY e.date_prevue, e.id
        LIMIT 1
        SQL;

    public function __construct(private Connection $connexion) {}

    /** @return array<string, mixed>|false */
    public function lire(FiltresFinance $filtres, \DateTimeImmutable $jour): array|false
    {
        return $this->connexion->fetchAssociative(self::SQL, FiltreProjets::parametres($filtres) + ['jour' => $jour->format('Y-m-d')]);
    }
}
