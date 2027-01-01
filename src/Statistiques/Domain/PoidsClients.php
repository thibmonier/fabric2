<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/**
 * Le bloc « N clients font X % de l'activité » : les cinq premiers clients par montant de contrats actifs (comme la maquette), chacun avec sa part du total,
 * et la part cumulée de ces N clients. Parts et cumul sont arrondis à l'entier sur les montants exacts : le cumul peut différer d'un point de la somme des parts affichées.
 * Sans contrat actif : aucune ligne, jamais de part inventée.
 */
final readonly class PoidsClients
{
    public const int PREMIERS = 5;

    /** @param list<PartClient> $lignes */
    private function __construct(public array $lignes, public int $nombre, public int $partCumulee) {}

    /** @param list<MontantClient> $montants un élément par client */
    public static function depuis(array $montants): self
    {
        $total = array_sum(array_map(static fn(MontantClient $m): int => $m->montant->centiemes(), $montants));
        if ($total <= 0) {
            return new self([], 0, 0);
        }
        usort($montants, static fn(MontantClient $a, MontantClient $b): int => [$b->montant->centiemes(), $a->nom] <=> [$a->montant->centiemes(), $b->nom]);
        $premiers = \array_slice($montants, 0, self::PREMIERS);
        $cumul = array_sum(array_map(static fn(MontantClient $m): int => $m->montant->centiemes(), $premiers));

        return new self(
            array_map(static fn(MontantClient $m): PartClient => new PartClient($m->nom, $m->montant, self::pourcent($m->montant->centiemes(), $total)), $premiers),
            \count($premiers),
            self::pourcent($cumul, $total),
        );
    }

    public function estVide(): bool
    {
        return [] === $this->lignes;
    }

    private static function pourcent(int $part, int $total): int
    {
        return intdiv(200 * $part + $total, 2 * $total);
    }
}
