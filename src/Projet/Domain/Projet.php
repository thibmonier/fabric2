<?php

declare(strict_types=1);

// Story: US-002, US-006, US-008

namespace App\Projet\Domain;

/**
 * Projet importé. `chefProjetCode` est le code du profil Utilisateur (module Acces, ex. « camille-cp ») du chef de projet :
 * c'est la clé de la liste des projets par chef de projet (US-003). Pas de clé étrangère : d'autres chefs de projet que
 * les profils simulés peuvent figurer dans un import.
 * `budgetJoursRevise` : budget en jours après révision (dérive de US-006) ; absent, la dérive se compare au vendu.
 * `coutPrevu` et `achats` (euros, US-008) : base de la marge vendue et de la marge à terminaison.
 */
final readonly class Projet
{
    public function __construct(
        public string $id,
        public Client $client,
        public string $code,
        public string $nom,
        public string $type,
        public string $chefProjetCode,
        public ?string $montantContrat,
        public ?string $budgetJoursRevise,
        public ?\DateTimeImmutable $debut,
        public ?\DateTimeImmutable $finPrevue,
        public string $sourceId,
        public string $cleSource,
        public ?string $coutPrevu = null,
        public ?string $achats = null,
    ) {}
}
