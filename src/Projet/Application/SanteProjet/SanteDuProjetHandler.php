<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Application\SanteProjet;

use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\SanteProjets;
use App\Projet\Domain\StatutCalcule;
use App\Shared\Domain\Horloge;

/** Le droit PROJET_VOIR est exigé par l'appelant. Nul tant que le projet n'a jamais été évalué : jamais vert par défaut. */
final readonly class SanteDuProjetHandler
{
    public function __construct(private SanteProjets $sante, private PointHebdoRepository $points, private Horloge $horloge) {}

    public function __invoke(string $projetId): ?SanteDuProjet
    {
        $statut = $this->sante->dernieres([$projetId])[$projetId] ?? null;
        if (null === $statut) {
            return null;
        }
        $analyse = [] !== $this->points->projetsAvecPoint([$projetId], PointHebdo::lundiDe($this->horloge->maintenant()));

        return new SanteDuProjet($statut, StatutCalcule::Rouge === $statut && !$analyse);
    }
}
