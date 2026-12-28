<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

/**
 * Projets de test des marges (US-008). Chaque personne a travaillé 10 j à 400 €/j (profil « dev ») ; le reste à faire est de 20 j.
 * Montant 100 000 €, coût prévu 70 000 € (marge vendue 30 %), achats 10 000 €.
 *
 *  - 6 personnes : consommé 24 000 € (60 j), reste à faire 20 j × 400 € = 8 000 €, marge à terminaison 58 %.
 *  - 2 personnes : consommé 8 000 € (20 j), reste à faire 20 j × 400 € = 8 000 €, marge à terminaison 74 %.
 */
final class CasMarges
{
    public function __construct(private readonly BaseProjets $base) {}

    /** @return array{string, string} projet et lot */
    public function avecPersonnes(int $personnes, string $chef = 'camille-cp', ?string $montant = '100000', string $coutPrevu = '70000', string $achats = '10000'): array
    {
        $this->base->definirCoutProfil('dev', '400');
        [$projet, $lot] = $this->base->creerProjetValorise($chef, array_fill(0, $personnes, 'dev'), $montant, $coutPrevu, $achats);
        $this->base->ajouterResteAFaire($lot, '20');

        return [$projet, $lot];
    }
}
