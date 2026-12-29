<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Dérive = (atterrissage − budget révisé) / budget révisé ; seuils en centièmes de pourcent (orange 5 %, rouge 10 % par défaut). */
final readonly class RegleDeriveBudget implements RegleAlerte
{
    public const string CODE = 'derive_budget';

    public function code(): string
    {
        return self::CODE;
    }

    public function evaluer(FaitsProjet $faits, SeuilsRegle $seuils): ?ResultatRegle
    {
        $budget = $faits->budgetRevise;
        if (null === $faits->atterrissage || null === $budget || $budget <= 0) {
            return null;
        }
        $derive = $faits->atterrissage - $budget;
        $niveau = $derive > 0 ? $this->niveau($derive, $budget, $seuils) : null;
        if (null === $niveau) {
            return null;
        }

        return new ResultatRegle(
            self::CODE,
            $niveau,
            // Tronquée, jamais arrondie : « 10,00 % » ne s'affiche que si le seuil critique est vraiment franchi.
            Centiemes::texte(intdiv($derive * 10000, $budget)),
            Centiemes::texte($seuils->pour($niveau)),
            'pct',
            \sprintf('Atterrissage à %s j pour %s j de budget révisé.', Centiemes::texte($faits->atterrissage), Centiemes::texte($budget)),
        );
    }

    /** Comparaison exacte sans division : dérive / budget ≥ seuil % ⇔ dérive × 10 000 ≥ seuil × budget (seuil en centièmes de %). */
    private function niveau(int $derive, int $budget, SeuilsRegle $seuils): ?NiveauAlerte
    {
        if (null !== $seuils->rouge && $derive * 10000 >= $seuils->rouge * $budget) {
            return NiveauAlerte::Rouge;
        }

        return null !== $seuils->orange && $derive * 10000 >= $seuils->orange * $budget ? NiveauAlerte::Orange : null;
    }
}
