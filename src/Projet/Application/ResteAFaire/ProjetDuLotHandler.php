<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Application\ResteAFaire;

use App\Projet\Domain\LotInconnu;
use App\Projet\Domain\LotRepository;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetLecture;

/** Le projet d'un lot, sujet des droits (ProjetVoter) de la saisie et de l'historique. */
final readonly class ProjetDuLotHandler
{
    public function __construct(private LotRepository $lots, private ProjetLecture $projets) {}

    /** @throws LotInconnu */
    public function __invoke(string $lotId): ProjetConsomme
    {
        $projetId = $this->lots->projetIdDuLot($lotId) ?? throw LotInconnu::pourId($lotId);

        return $this->projets->trouver($projetId) ?? throw LotInconnu::pourId($lotId);
    }
}
