<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use Doctrine\DBAL\Connection;

/**
 * Montant des contrats actifs par client : projets sous contrat (montant positif) dont la fin prévue n'est pas passée (ou inconnue).
 * Les filtres de type et de chef de projet s'appliquent, le filtre client non : un seul client pèserait toujours 100 %.
 */
final readonly class RequetePoidsClientsFinance
{
    private const string SQL = <<<'SQL'
        SELECT cl.nom, SUM(p.montant_contrat)::text AS montant
        FROM projet p
        JOIN client cl ON cl.id = p.client_id
        WHERE p.montant_contrat > 0 AND (p.fin_prevue IS NULL OR p.fin_prevue >= :jour) AND (CAST(:type AS varchar) IS NULL OR p.type = CAST(:type AS varchar))
          AND (CAST(:chef AS varchar) IS NULL OR p.chef_projet_code = CAST(:chef AS varchar))
        GROUP BY cl.id, cl.nom
        SQL;

    public function __construct(private Connection $connexion) {}

    /** @return list<array<string, mixed>> un client par ligne, non classé */
    public function lire(?string $type, ?string $chefProjet, \DateTimeImmutable $jour): array
    {
        return $this->connexion->fetchAllAssociative(self::SQL, ['type' => $type, 'chef' => $chefProjet, 'jour' => $jour->format('Y-m-d')]);
    }
}
