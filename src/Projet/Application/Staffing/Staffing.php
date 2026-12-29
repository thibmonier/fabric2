<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Application\Staffing;

/** Staffing prévu d'un projet sur une fenêtre de semaines : par personne et par profil. Mêmes données pour l'écran et l'API. */
final readonly class Staffing
{
    /**
     * @param list<SemaineStaffing>  $semaines
     * @param list<PersonneStaffing> $personnes
     * @param list<ProfilStaffing>   $profils
     */
    public function __construct(
        public \DateTimeImmutable $debut,
        public \DateTimeImmutable $fin,
        public array $semaines,
        public array $personnes,
        public array $profils,
    ) {}

    public function estVide(): bool
    {
        return [] === $this->personnes;
    }
}
