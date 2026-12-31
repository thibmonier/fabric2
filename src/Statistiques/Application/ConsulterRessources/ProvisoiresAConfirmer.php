<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Application\ConsulterRessources;

/** Les affectations provisoires (personne et semaine) des quatre premières semaines, à confirmer ; `depuis` est la première semaine concernée. */
final readonly class ProvisoiresAConfirmer
{
    public function __construct(public int $nombre, public ?\DateTimeImmutable $depuis) {}
}
