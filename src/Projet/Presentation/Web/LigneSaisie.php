<?php

declare(strict_types=1);

// Story: US-033, US-063

namespace App\Projet\Presentation\Web;

use App\Projet\Domain\ResteAFaire;

/** Une ligne du formulaire de saisie d'un lot : un profil du référentiel, prêt à afficher, le gabarit n'a aucune décision à prendre. */
final readonly class LigneSaisie
{
    public function __construct(
        public string $profil,
        public string $libelle,
        /** La dernière saisie de ce profil sur le lot, nulle tant que personne n'a saisi : « Non saisi », jamais zéro. */
        public ?ResteAFaire $derniere,
        /** La valeur actuellement dans le champ. */
        public string $valeur,
        public ?string $erreur,
    ) {}
}
