<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Application\ChiffresBu\ContexteNote;
use App\Statistiques\Application\ChiffresBu\Indicateurs\IndicateurAbstrait;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Quantite;

/** Indicateur ajouté sans rien modifier d'autre (US-049, CA-2) : la valeur est le nombre de personnes du mois. */
final class IndicateurFactice extends IndicateurAbstrait
{
    public function code(): string
    {
        return 'test';
    }

    public function ordre(): int
    {
        return 99;
    }

    public function libelle(): string
    {
        return 'Indicateur de test';
    }

    public function unite(): string
    {
        return 'eur';
    }

    public function formule(): string
    {
        return 'nombre de personnes ayant saisi du temps';
    }

    public function source(): string
    {
        return 'temps';
    }

    public function description(): string
    {
        return 'Indicateur ajouté par un test';
    }

    public function valeur(MoisChiffres $mois): ?Quantite
    {
        return 0 === $mois->personnes ? null : Quantite::depuis((string) $mois->personnes);
    }

    public function operandes(MoisChiffres $mois): array
    {
        return [];
    }

    public function note(ContexteNote $contexte): string
    {
        return 'Note de test';
    }
}
