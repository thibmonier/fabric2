<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Application\MargePerdue;

use App\Projet\Application\ListerProjets\ProjetListe;
use App\Projet\Domain\Centiemes;
use App\Projet\Domain\Statut;
use App\Statistiques\Domain\MargePerduProjet;
use App\Statistiques\Domain\Quantite;

/**
 * « Marge perdue à terminaison » de l'accueil : la marge perdue de chaque projet critique (santé rouge), cumulée. La règle d'un projet est `MargePerduProjet`, la même que sur l'écran Finance ; seul le périmètre diffère (critiques ici, tous les projets sous leur marge vendue sur Finance).
 * Les marges lues sont celles de la liste, déjà masquées (US-008) : un projet à marge masquée ou sans marge calculable est exclu et compté, jamais chiffré.
 */
final readonly class MargePerdueHandler
{
    /** @param list<ProjetListe> $lignes */
    public function __invoke(array $lignes): MargePerdue
    {
        $total = 0;
        $projets = 0;
        $exclus = 0;
        foreach ($lignes as $ligne) {
            if (Statut::Rouge !== $ligne->sante) {
                continue;
            }
            $perte = $this->perteEnCentimes($ligne);
            if (null === $perte) {
                ++$exclus;
                continue;
            }
            $total += $perte;
            ++$projets;
        }

        return new MargePerdue(0 === $projets ? null : Centiemes::texte($total), $projets, $exclus);
    }

    private function perteEnCentimes(ProjetListe $ligne): ?int
    {
        $montant = $ligne->indicateurs->venduEuros;
        if (null === $montant || null !== $ligne->indicateurs->margeATerminaison->raisonMasquage) {
            return null;
        }

        return MargePerduProjet::euros(
            Quantite::depuis($montant),
            self::marge($ligne->indicateurs->margeVendue->valeur),
            self::marge($ligne->indicateurs->margeATerminaison->valeur),
        )?->centiemes();
    }

    private static function marge(?string $valeur): ?Quantite
    {
        return null === $valeur ? null : Quantite::depuis($valeur);
    }
}
