<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

/** Marge à terminaison et marge vendue de l'ensemble, pondérées par les contrats des projets où les deux sont calculables (ADR-012) ; null sinon, jamais zéro. */
final readonly class MargesAgregees
{
    private function __construct(public ?Quantite $aTerminaison, public ?Quantite $vendue) {}

    /** @param list<ProjetDashboard> $projets */
    public static function depuis(array $projets): self
    {
        $finances = array_map(static fn(ProjetDashboard $p): ProjetFinance => $p->chiffres, $projets);
        $calculables = array_values(array_filter($finances, static fn(ProjetFinance $p): bool => null !== FormulesProjetFinance::margeATerminaisonEuros($p) && null !== FormulesProjetFinance::margeVendueEuros($p)));
        $montant = Somme::des(array_map(static fn(ProjetFinance $p): Quantite => $p->montant, $calculables));
        if (null === $montant || $montant->estNul()) {
            return new self(null, null);
        }

        return new self(self::part($calculables, FormulesProjetFinance::margeATerminaisonEuros(...), $montant), self::part($calculables, FormulesProjetFinance::margeVendueEuros(...), $montant));
    }

    /**
     * @param list<ProjetFinance>                 $projets
     * @param \Closure(ProjetFinance): ?Quantite $euros
     */
    private static function part(array $projets, \Closure $euros, Quantite $montant): Quantite
    {
        return Quantite::depuis((Somme::des(array_map($euros, $projets)) ?? Quantite::zero())->enPourcentDe($montant));
    }
}
