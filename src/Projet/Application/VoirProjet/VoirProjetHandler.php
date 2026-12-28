<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Application\VoirProjet;

use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\ProjetLecture;

/** Le droit PROJET_VOIR est exigé par l'appelant (voter) sur le projet renvoyé : refus par défaut. */
final readonly class VoirProjetHandler
{
    public function __construct(private ProjetLecture $projets) {}

    /** @throws ProjetInconnu */
    public function __invoke(string $id): ProjetConsomme
    {
        return $this->projets->trouver($id) ?? throw ProjetInconnu::pourId($id);
    }
}
