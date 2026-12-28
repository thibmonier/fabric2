<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

enum StatutImport: string
{
    case Recu = 'recu';
    case Valide = 'valide';
    case Applique = 'applique';
    case Rejete = 'rejete';

    /** Le statut n'est jamais montré par sa seule couleur : toujours ce libellé. */
    public function libelle(): string
    {
        return match ($this) {
            self::Recu => 'Reçu, en attente de traitement',
            self::Valide => 'Validé, écriture en cours',
            self::Applique => 'Appliqué',
            self::Rejete => 'Rejeté',
        };
    }

    public function estTermine(): bool
    {
        return self::Applique === $this || self::Rejete === $this;
    }
}
