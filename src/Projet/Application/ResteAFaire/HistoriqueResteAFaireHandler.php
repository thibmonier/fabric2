<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Application\ResteAFaire;

use App\Projet\Domain\ResteAFaire;
use App\Projet\Domain\ResteAFaireRepository;

/** Le droit PROJET_VOIR est exigé par l'appelant, sur le projet du lot. */
final readonly class HistoriqueResteAFaireHandler
{
    public function __construct(private ResteAFaireRepository $saisies) {}

    /** @return list<ResteAFaire> la plus récente en premier */
    public function __invoke(string $lotId): array
    {
        return $this->saisies->historique($lotId);
    }
}
