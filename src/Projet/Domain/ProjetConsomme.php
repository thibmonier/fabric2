<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Domain;

use App\Shared\Domain\ProjetAvecResponsable;

/** Projet tel que la liste et la page projet le montrent : consommé en jours = somme des temps (décimal en texte, ex. « 12.50 »). */
final readonly class ProjetConsomme implements ProjetAvecResponsable
{
    public function __construct(
        public string $id,
        public string $code,
        public string $nom,
        public string $client,
        public string $type,
        public string $chefProjet,
        public string $consomme,
    ) {}

    public function chefProjetCode(): string
    {
        return $this->chefProjet;
    }
}
