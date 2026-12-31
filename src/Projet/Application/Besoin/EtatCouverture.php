<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Application\Besoin;

enum EtatCouverture: string
{
    case NonCouvert = 'non_couvert';
    case Couvert = 'couvert';
    case CouvertEnProvisoire = 'couvert_en_provisoire';

    /** Le statut n'est jamais porté par la seule couleur : ce libellé est toujours écrit. */
    public function libelle(): string
    {
        return match ($this) {
            self::NonCouvert => 'Non couvert',
            self::Couvert => 'Couvert',
            self::CouvertEnProvisoire => 'Couvert en provisoire',
        };
    }
}
