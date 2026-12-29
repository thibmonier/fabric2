<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/**
 * Ce que les règles d'alerte lisent d'un projet : nombres en centièmes de jour, absents (null) tant que la donnée n'existe pas.
 * `pointSuivi` : au moins un point hebdomadaire déjà enregistré (le chef de projet suit ce projet semaine par semaine).
 */
final readonly class FaitsProjet
{
    public function __construct(
        public ?int $consomme,
        public ?int $budgetRevise,
        public ?int $atterrissage,
        public bool $pointDeLaSemaine,
        public bool $pointSuivi,
        public int $joursDepuisLundi,
        public ?int $joursDepuisResteAFaire,
    ) {}
}
