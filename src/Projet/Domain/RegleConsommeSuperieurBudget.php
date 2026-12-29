<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Seuil critique : consommé strictement supérieur au budget révisé. Remplace le seuil évalué directement au sprint 4. */
final readonly class RegleConsommeSuperieurBudget implements RegleAlerte
{
    public const string CODE = 'consomme_superieur_budget';

    public function code(): string
    {
        return self::CODE;
    }

    public function evaluer(FaitsProjet $faits, SeuilsRegle $seuils): ?ResultatRegle
    {
        if (null === $faits->consomme || null === $faits->budgetRevise || $faits->consomme <= $faits->budgetRevise) {
            return null;
        }

        return new ResultatRegle(
            self::CODE,
            NiveauAlerte::Rouge,
            Centiemes::texte($faits->consomme),
            Centiemes::texte($faits->budgetRevise),
            'jours',
            \sprintf('Consommé de %s j pour %s j de budget révisé.', Centiemes::texte($faits->consomme), Centiemes::texte($faits->budgetRevise)),
        );
    }
}
