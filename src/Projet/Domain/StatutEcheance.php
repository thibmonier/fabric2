<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Domain;

/** Étape de facturation d'une échéance ; la valeur est celle du format commun d'import (docs/format-commun.md). */
enum StatutEcheance: string
{
    case Prevue = 'prevue';
    case AFacturer = 'a_facturer';
    case Facturee = 'facturee';
    case Encaissee = 'encaissee';

    /** Facturée ou encaissée : la date de facturation est alors obligatoire et aucune alerte ne vaut. */
    public function estFacture(): bool
    {
        return self::Facturee === $this || self::Encaissee === $this;
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Prevue => 'Prévue',
            self::AFacturer => 'À facturer',
            self::Facturee => 'Facturée',
            self::Encaissee => 'Encaissée',
        };
    }
}
