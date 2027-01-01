<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use Doctrine\DBAL\Connection;

/**
 * Montant des contrats actifs par client : projets sous contrat (montant positif) dont la fin prévue n'est pas passée (ou inconnue).
 * Le filtre de type s'applique, le filtre client non : un seul client pèserait toujours 100 %.
 */
final readonly class RequetePoidsClientsFinance
{
    private const string SQL = <<<'SQL'
        SELECT cl.nom, SUM(p.montant_contrat)::text AS montant
        FROM projet p
        JOIN client cl ON cl.id = p.client_id
        WHERE p.montant_contrat > 0 AND (p.fin_prevue IS NULL OR p.fin_prevue >= :jour) AND (CAST(:type AS varchar) IS NULL OR p.type = CAST(:type AS varchar))
        GROUP BY cl.id, cl.nom
        SQL;

    public function __construct(private Connection $connexion) {}

    /** @return list<array<string, mixed>> un client par ligne, non classé */
    public function lire(?string $type, \DateTimeImmutable $jour): array
    {
        return $this->connexion->fetchAllAssociative(self::SQL, ['type' => $type, 'jour' => $jour->format('Y-m-d')]);
    }
}
