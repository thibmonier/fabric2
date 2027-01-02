<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Domain;

/** Jours d'affectation ferme d'une personne qui n'ont aucun temps saisi sur une semaine passée, en centièmes de jour. */
final readonly class NonSaisi
{
    public function __construct(public string $personneId, public string $personne, public ?string $profil, public \DateTimeImmutable $semaine, public int $jours) {}
}
