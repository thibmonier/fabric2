<?php

declare(strict_types=1);

// Story: US-033

namespace App\Projet\Presentation\Web;

use App\Projet\Domain\ResteAFaire;

/** Une ligne du tableau de saisie, prête à afficher : le gabarit n'a aucune décision à prendre. */
final readonly class LigneSaisie
{
    public function __construct(
        public string $lotId,
        public string $libelle,
        public ?ResteAFaire $derniere,
        /** La valeur enregistrée telle qu'on la saisit (« 42,5 »), nulle sans saisie. */
        public ?string $enregistre,
        /** La valeur actuellement dans le champ. */
        public string $valeur,
        /** Vrai si la valeur du champ diffère de la valeur enregistrée : le bouton est alors actif. */
        public bool $modifie,
        public ?string $erreur,
    ) {}
}
