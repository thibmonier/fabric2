<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu\Indicateurs;

use App\Statistiques\Application\ChiffresBu\ContexteNote;
use App\Statistiques\Application\ChiffresBu\Operande;
use App\Statistiques\Domain\CarnetCommandes;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Quantite;

/** Montant restant à produire sur les contrats. */
final class Carnet extends IndicateurAbstrait
{
    public function code(): string
    {
        return 'carnet';
    }

    public function ordre(): int
    {
        return 70;
    }

    public function libelle(): string
    {
        return 'Carnet de commandes';
    }

    public function unite(): string
    {
        return 'eur';
    }

    public function formule(): string
    {
        return CarnetCommandes::FORMULE;
    }

    public function source(): string
    {
        return 'temps';
    }

    public function description(): string
    {
        return 'Montant restant à produire sur les contrats';
    }

    public function valeur(MoisChiffres $mois): ?Quantite
    {
        return $mois->carnet();
    }

    public function operandes(MoisChiffres $mois): array
    {
        return [new Operande('Projets au carnet', Quantite::depuis((string) $mois->nombreDeProjetsAuCarnet()), 'n')];
    }

    public function note(ContexteNote $contexte): string
    {
        return 'Montant restant à produire sur les contrats';
    }

    public function enKiloEuros(): bool
    {
        return true;
    }
}
