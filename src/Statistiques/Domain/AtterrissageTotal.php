<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

/**
 * Atterrissage total face au vendu (ADR-012) : la somme des atterrissages et celle des vendus portent sur les mêmes projets, ceux dont le reste à faire est saisi ;
 * les autres sont comptés à part. Sans projet calculable, rien n'est dit (null), jamais zéro.
 */
final readonly class AtterrissageTotal
{
    private function __construct(public ?Quantite $atterrissage, public ?Quantite $vendu, public int $sansResteAFaire) {}

    /** @param list<ProjetDashboard> $projets */
    public static function depuis(array $projets): self
    {
        $calculables = array_values(array_filter($projets, static fn(ProjetDashboard $p): bool => null !== $p->atterrissage()));

        return new self(
            Somme::des(array_map(static fn(ProjetDashboard $p): ?Quantite => $p->atterrissage(), $calculables)),
            Somme::des(array_map(static fn(ProjetDashboard $p): Quantite => $p->vendu(), $calculables)),
            \count($projets) - \count($calculables),
        );
    }
}
