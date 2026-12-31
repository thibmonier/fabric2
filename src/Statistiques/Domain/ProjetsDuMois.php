<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Domain;

/** Famille « contrats » des chiffres d'un mois : CA produit, marge, TJM et carnet, déduits des projets valorisés et du carnet de commandes. */
final readonly class ProjetsDuMois
{
    /**
     * @param list<ProjetValorise> $projets
     * @param list<ProjetCarnet>   $carnet
     */
    public function __construct(private array $projets, private array $carnet) {}

    public function caProduit(): ?Quantite
    {
        return CaProduit::total(array_map(static fn(ProjetValorise $p): ?Quantite => CaProduit::deProjet($p->montant, $p->budgetJours, $p->jours), $this->projets));
    }

    public function marge(): ?Quantite
    {
        return MargeBu::pourcentage($this->caProduit(), $this->coutDesJoursValorises());
    }

    public function tjmRealise(): ?Quantite
    {
        return TjmRealise::calculer($this->caProduit(), $this->joursValorises());
    }

    public function carnet(): ?Quantite
    {
        return CarnetCommandes::total(array_map(static fn(ProjetCarnet $p): ?Quantite => CarnetCommandes::deProjet($p->montant, $p->consomme, $p->resteAFaire), $this->carnet));
    }

    public function nombreValorises(): int
    {
        return \count($this->valorises());
    }

    public function nombreAuCarnet(): int
    {
        return \count(array_filter($this->carnet, static fn(ProjetCarnet $p): bool => null !== CarnetCommandes::deProjet($p->montant, $p->consomme, $p->resteAFaire)));
    }

    public function joursValorises(): Quantite
    {
        return array_reduce($this->valorises(), static fn(Quantite $somme, ProjetValorise $p): Quantite => $somme->plus($p->jours), Quantite::zero());
    }

    public function coutDesJoursValorises(): ?Quantite
    {
        $couts = [];
        foreach ($this->valorises() as $projet) {
            if (null === $projet->cout) {
                return null;
            }
            $couts[] = $projet->cout;
        }

        return Somme::des($couts);
    }

    /** @return list<ProjetValorise> */
    private function valorises(): array
    {
        return array_values(array_filter($this->projets, static fn(ProjetValorise $p): bool => null !== CaProduit::deProjet($p->montant, $p->budgetJours, $p->jours)));
    }
}
