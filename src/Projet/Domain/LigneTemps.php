<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Domain;

/** Temps d'une personne sur un lot du projet pendant une semaine (désignée par son lundi), en centièmes de jour. Profil et lot absents : `null`. */
final readonly class LigneTemps
{
    public function __construct(public string $personneId, public string $personne, public ?string $profil, public ?string $lot, public \DateTimeImmutable $semaine, public int $jours) {}
}
