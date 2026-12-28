<?php

declare(strict_types=1);

// Story: US-006

namespace App\Projet\Domain;

/**
 * Reste à faire d'un lot (en jours), saisi par un chef de projet. Historique en ajout seul : une nouvelle saisie
 * s'ajoute, la dernière fait foi. `lotId` désigne un lot par identifiant (la saisie arrive avec US-007).
 */
final readonly class ResteAFaire
{
    public function __construct(
        public string $id,
        public string $lotId,
        public ?string $profilCode,
        public string $jours,
        public ?string $commentaire,
        public string $saisiPar,
        public \DateTimeImmutable $saisiLe,
    ) {}
}
