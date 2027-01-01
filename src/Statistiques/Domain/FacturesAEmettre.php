<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/**
 * Le bloc « Factures à émettre » : les prochaines échéances non facturées par date (les plus anciennes, donc les retards, d'abord), limitées à cinq lignes,
 * et le nombre et le total de toutes celles du périmètre (nul sans échéance). Indépendant de la période : « à date », comme le retard de facturation.
 */
final readonly class FacturesAEmettre
{
    public const int LIMITE = 5;

    /** @param list<EcheanceAEmettre> $echeances */
    public function __construct(public array $echeances, public int $nombre, public ?Quantite $total) {}

    public function estVide(): bool
    {
        return 0 === $this->nombre;
    }

    /** Échéances non montrées, au-delà de la limite. */
    public function reste(): int
    {
        return $this->nombre - \count($this->echeances);
    }
}
