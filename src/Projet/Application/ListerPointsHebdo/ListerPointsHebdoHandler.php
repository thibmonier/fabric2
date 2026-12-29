<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Application\ListerPointsHebdo;

use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoRepository;

/** Le droit PROJET_VOIR est exigé par l'appelant. */
final readonly class ListerPointsHebdoHandler
{
    public function __construct(private PointHebdoRepository $points) {}

    /** @return list<PointHebdo> le plus récent en premier */
    public function __invoke(string $projetId): array
    {
        return $this->points->historique($projetId);
    }
}
