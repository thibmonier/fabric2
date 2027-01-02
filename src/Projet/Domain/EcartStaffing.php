<?php

declare(strict_types=1);

// Story: US-061

namespace App\Projet\Domain;

/**
 * Écart entre le reste à faire et les jours affectés (ADR-012, règle de l'US-061) : écart = reste à faire − jours affectés, une fois avec le ferme seul,
 * une fois avec le provisoire en plus. Positif : jours non couverts ; négatif : staffing supérieur au reste à faire. Formule pure, en centièmes entiers.
 */
final readonly class EcartStaffing
{
    private function __construct(private int $resteAFaire, private int $ferme, private int $provisoire) {}

    /** @param iterable<SemaineAffectee> $semaines l'horizon lu, à partir de la semaine courante */
    public static function calculer(int $resteAFaire, iterable $semaines): self
    {
        $ferme = 0;
        $provisoire = 0;
        foreach ($semaines as $semaine) {
            $ferme += $semaine->ferme;
            $provisoire += $semaine->provisoire;
        }

        return new self($resteAFaire, $ferme, $provisoire);
    }

    public function ecartFerme(): int
    {
        return $this->resteAFaire - $this->ferme;
    }

    public function ecartAvecProvisoire(): int
    {
        return $this->resteAFaire - $this->ferme - $this->provisoire;
    }

    /** Couvert : le ferme et le provisoire ensemble atteignent le reste à faire. */
    public function estCouvert(): bool
    {
        return $this->ecartAvecProvisoire() <= 0;
    }

    public function resteAFaireTexte(): string
    {
        return Centiemes::texte($this->resteAFaire);
    }

    public function affecteFermeTexte(): string
    {
        return Centiemes::texte($this->ferme);
    }

    public function affecteProvisoireTexte(): string
    {
        return Centiemes::texte($this->provisoire);
    }

    public function ecartFermeTexte(): string
    {
        return Centiemes::texte($this->ecartFerme());
    }

    public function ecartAvecProvisoireTexte(): string
    {
        return Centiemes::texte($this->ecartAvecProvisoire());
    }
}
