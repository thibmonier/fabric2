<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

/** Nombre de projets actifs par santé ; un projet jamais évalué est compté à part, jamais « sous contrôle » par défaut. */
final readonly class RepartitionSante
{
    private function __construct(public int $critiques, public int $aSurveiller, public int $sousControle, public int $nonEvalues) {}

    /** @param list<ProjetDashboard> $projets */
    public static function depuis(array $projets): self
    {
        $nombre = static fn(?SanteProjet $sante): int => \count(array_filter($projets, static fn(ProjetDashboard $p): bool => $p->sante === $sante));

        return new self($nombre(SanteProjet::Critique), $nombre(SanteProjet::ASurveiller), $nombre(SanteProjet::SousControle), $nombre(null));
    }

    public function total(): int
    {
        return $this->critiques + $this->aSurveiller + $this->sousControle + $this->nonEvalues;
    }
}
