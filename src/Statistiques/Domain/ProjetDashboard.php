<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

/**
 * Un projet actif du dashboard Projets. `chiffres` réutilise le projet de l'écran Finance (contrat, vendu, consommé, reste, coûts) : les jours et le facturé de la période n'y servent pas.
 * Le vendu est le budget des lots en jours ; l'atterrissage et la dérive n'existent que si le reste à faire est saisi.
 */
final readonly class ProjetDashboard
{
    public function __construct(
        public string $id,
        public string $nom,
        public string $client,
        public string $chefProjet,
        public string $type,
        public ?SanteProjet $sante,
        public ProjetFinance $chiffres,
        public ?\DateTimeImmutable $prochainJalon,
    ) {}

    public function vendu(): Quantite
    {
        return $this->chiffres->budgetJours;
    }

    public function atterrissage(): ?Quantite
    {
        return Atterrissage::calculer($this->chiffres->consomme, $this->chiffres->resteAFaire);
    }

    /** @return ?string pourcentage du vendu, texte à deux décimales ; null sans atterrissage ou sans budget */
    public function derive(): ?string
    {
        return Derive::pourcentage($this->atterrissage(), $this->vendu());
    }

    public function margeATerminaison(): ?Quantite
    {
        return FormulesProjetFinance::margeATerminaison($this->chiffres);
    }

    public function margeVendue(): ?Quantite
    {
        return FormulesProjetFinance::margeVendue($this->chiffres);
    }
}
