<?php

declare(strict_types=1);

// Story: US-002, US-005

namespace App\Integration\Domain;

enum StatutImport: string
{
    case Recu = 'recu';
    case Valide = 'valide';
    case Applique = 'applique';
    case Rejete = 'rejete';
    /** Le même lot a déjà été appliqué sans anomalie ouverte : le rejeu n'a rien écrit (US-005). */
    case DejaApplique = 'deja_applique';

    /** Le statut n'est jamais montré par sa seule couleur : toujours ce libellé. */
    public function libelle(): string
    {
        return match ($this) {
            self::Recu => 'Reçu, en attente de traitement',
            self::Valide => 'Validé, écriture en cours',
            self::Applique => 'Appliqué',
            self::Rejete => 'Rejeté',
            self::DejaApplique => 'Déjà appliqué, rien à écrire',
        };
    }

    public function estTermine(): bool
    {
        return self::Applique === $this || self::Rejete === $this || self::DejaApplique === $this;
    }
}
